<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Functional;

use Doctrine\Persistence\ManagerRegistry;
use Jul6Art\CrudBundle\Exception\CrudException;
use Jul6Art\CrudBundle\Model\EntityReader;
use Jul6Art\CrudBundle\Tests\Fixtures\Entity\Contact;
use Jul6Art\CrudBundle\Tests\Fixtures\Entity\Timestamped;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(EntityReader::class)]
final class EntityReaderTest extends AbstractFunctionalTestCase
{
    public function testEveryKindOfFieldIsToldApart(): void
    {
        $model = $this->reader()->read(Contact::class);

        $kinds = [];
        foreach ($model->fields as $field) {
            $kinds[$field->name] = $field->kind;
        }

        self::assertSame('id', $model->identifier);
        self::assertSame(['email', 'url', 'phone', 'text', 'money', 'decimal', 'float', 'boolean', 'date', 'datetime', 'json', 'enum', 'relation'], [
            $kinds['email'], $kinds['website'], $kinds['phone'], $kinds['notes'], $kinds['budgetCents'], $kinds['rate'], $kinds['ratio'],
            $kinds['active'], $kinds['birthday'], $kinds['lastSeenAt'], $kinds['tags'], $kinds['status'], $kinds['company'],
        ]);
        self::assertTrue($model->isSoftDeletable());
        self::assertTrue($model->field('company')?->isRequired());
        self::assertFalse($model->field('createdAt')?->isEditable(), 'A timestamp is written by the application, never by a form.');
    }

    public function testAShortNameFindsItsEntity(): void
    {
        self::assertSame(Contact::class, $this->reader()->resolve('contact', 'App'));
    }

    public function testAMappedSuperclassIsRefusedSayingWhat(): void
    {
        $this->expectException(CrudException::class);
        $this->expectExceptionMessageIsOrContains('is a mapped superclass');

        $this->reader()->resolve(Timestamped::class, 'App');
    }

    private function reader(): EntityReader
    {
        $registry = $this->boot(withOrm: true)->get('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $registry);

        return new EntityReader($registry);
    }
}
