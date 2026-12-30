<?php

declare(strict_types=1);

namespace ByTIC\DataObjects\Tests\Behaviors\Timestampable;

use ByTIC\DataObjects\Tests\AbstractTest;
use ByTIC\DataObjects\Tests\Fixtures\Dto\Timestampable\CreateTimestamps;
use ByTIC\DataObjects\Tests\Fixtures\Dto\Timestampable\CustomTimestampable;
use ByTIC\DataObjects\Tests\Fixtures\Dto\Timestampable\InheritTimestampable;
use ByTIC\DataObjects\Tests\Fixtures\Dto\Timestampable\NoProperties;
use ByTIC\DataObjects\Tests\Fixtures\Models\Books\Book;
use Mockery\Mock;
use Nip\Utility\Date;

/**
 * Class TimestampableTraitTest.
 */
class TimestampableTraitTest extends AbstractTest
{
    /**
     * @param $class
     * @param $expected
     * @return void
     * @dataProvider data_usesTimestamps
     */
    public function test_usesTimestamps($class, $expected)
    {
        $object = new $class();
        self::assertSame($expected, $object->usesTimestamps());
    }

    public function testGetTimestampsAttributes()
    {
        $object = new CustomTimestampable();

        self::assertSame(['created'], $object->getCreateTimestamps());
        self::assertSame(['modified'], $object->getUpdateTimestamps());
        self::assertSame([], $object->getTimestampAttributes(''));
        self::assertSame([], $object->getTimestampAttributes('test'));
        self::assertSame(['created', 'modified'], $object->getTimestampAttributes('create'));
        self::assertSame(['modified'], $object->getTimestampAttributes('update'));
    }

    public function testSetModelTimeAttribute()
    {
        $object = new CustomTimestampable();

        $now = Date::now();
        $object->setModelTimeAttribute('created', null);
        $created = $object->created;
        self::assertInstanceOf(\DateTime::class, $created);
        self::assertSame($now->toDateTimeString('minute'), $created->toDateTimeString('minute'));

        $object->setModelTimeAttribute('created', '');
        $created = $object->created;
        self::assertInstanceOf(\DateTime::class, $created);
        self::assertSame($now->toDateTimeString('minute'), $created->toDateTimeString('minute'));

        $object->setModelTimeAttribute('created', ' ');
        $created = $object->created;
        self::assertInstanceOf(\DateTime::class, $created);
        self::assertSame($now->toDateTimeString('minute'), $created->toDateTimeString('minute'));

        $now = $now->add('hour', 3);
        $object->setModelTimeAttribute('created', $now->timestamp);
        $created = $object->created;
        self::assertInstanceOf(\DateTime::class, $created);
        self::assertSame($now->toDateTimeString('minute'), $created->toDateTimeString('minute'));

        $now = $now->add('hour', 3);
        $object->setModelTimeAttribute('created', $now->toDateTimeString());
        $created = $object->created;
        self::assertInstanceOf(\DateTime::class, $created);
        self::assertSame($now->toDateTimeString('minute'), $created->toDateTimeString('minute'));

        self::expectException(\Exception::class);
        $object->setModelTimeAttribute('created', 'test');
    }

    public function testHookCastableTrait()
    {
        $book = new Book();
        $book->bootTimestampableTrait();

        $date1 = Date::now();
        $book->created_at = $date1->toDateTimeString();

        $dateGet = $book->created_at;
        self::assertInstanceOf(\DateTime::class, $dateGet);
        self::assertSame($date1->toDateTimeString(), $dateGet->toDateTimeString());
    }

    public function testUsesTimestampsCalledOnce()
    {
        /** @var Mock|NoProperties $book */
        $book = \Mockery::mock(NoProperties::class)->shouldAllowMockingProtectedMethods()->makePartial();
        $book->shouldReceive('usesTimestampsDefault')->once()->andReturn(true);

        $book->usesTimestamps();
        $book->usesTimestamps();
        $book->usesTimestamps();
        self::assertTrue($book->usesTimestamps());
    }

    public function testUpdatedTimestamps()
    {
        $book = new Book();
        $date1 = Date::now();
        $book->updatedTimestamps('create');

        $dateGet = $book->created_at;
        self::assertInstanceOf(\DateTime::class, $dateGet);
        self::assertSame($date1->toDateTimeString(), $dateGet->toDateTimeString());

        $dateOld = $date1->sub('days', 5);
        $date1 = Date::now();
        $book->created_at = $dateOld;
        $book->updatedTimestamps('update');

        $dateGet = $book->created_at;
        self::assertInstanceOf(\DateTime::class, $dateGet);
        self::assertSame($dateOld->toDateTimeString(), $dateGet->toDateTimeString());

        $dateGet = $book->updated_at;
        self::assertInstanceOf(\DateTime::class, $dateGet);
        self::assertSame($date1->toDateTimeString(), $dateGet->toDateTimeString());
    }

    public function testTouchTimestamps()
    {
        $old = '2020-01-02 03:04:05';
        $load = function () use ($old) {
            $book = new Book();
            $data = ['id' => 1, 'title' => 'Old', 'created_at' => $old, 'updated_at' => $old];
            $book->fill($data);
            $book->fillOriginal($data);

            return $book;
        };

        $book = $load();
        $book->touchTimestamps(['updated_at']);
        self::assertSame($old, (string) $book->updated_at, 'No change, no new time');
        self::assertFalse($book->isDirty());

        $book->title = 'New';
        $book->touchTimestamps(['updated_at']);
        self::assertEqualsWithDelta(time(), $book->updated_at->getTimestamp(), 5);
        self::assertSame($old, (string) $book->created_at);

        $book = $load();
        $book->title = 'New';
        $book->updated_at = '2021-01-01 00:00:00';
        $book->touchTimestamps(['updated_at']);
        self::assertSame('2021-01-01 00:00:00', (string) $book->updated_at, 'Set by hand');
    }

    public function testCreateTimestamps()
    {
        $object = new CreateTimestamps();

        self::assertSame(['created'], $object->getCreateTimestamps());
        self::assertSame([], $object->getUpdateTimestamps());
        self::assertSame([], $object->getTimestampAttributes(''));
        self::assertSame([], $object->getTimestampAttributes('test'));
        self::assertSame(['created'], $object->getTimestampAttributes('create'));
        self::assertSame([], $object->getTimestampAttributes('update'));
    }

    public function data_usesTimestamps()
    {
        return [
            [NoProperties::class, false],
            [InheritTimestampable::class, false],
            [CustomTimestampable::class, true],
            [CreateTimestamps::class, true],
        ];
    }
}
