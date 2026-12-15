<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Tests\Unit;

use Jul6Art\CrudBundle\Model\EntityModel;
use Jul6Art\CrudBundle\Model\Naming;
use Jul6Art\CrudBundle\Tests\Fixtures\Naming\DealStage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Naming::class)]
#[CoversClass(EntityModel::class)]
final class NamingTest extends TestCase
{
    public function testOneEntityGetsEveryCaseAFileNeeds(): void
    {
        $model = new EntityModel(DealStage::class, 'id', []);

        self::assertSame(
            ['DealStage', 'dealStage', 'deal_stage', 'deal-stage', 'DEAL_STAGE', 'DealStages', 'dealStages', 'deal_stages', 'deal-stages', 'Jul6Art\CrudBundle\Tests\Fixtures\Naming'],
            [$model->short, $model->var, $model->snake, $model->kebab, $model->upper, $model->pluralShort, $model->plural, $model->pluralSnake, $model->pluralKebab, $model->namespace],
        );
    }

    public function testOnlyTheLastWordIsMadePlural(): void
    {
        $naming = new Naming();

        self::assertSame('Companies', $naming->pluralize('Company'));
        self::assertSame('ProductCategories', $naming->pluralize('ProductCategory'));
        self::assertSame('deal_stages', $naming->pluralize('deal_stage'));
        self::assertSame('Created at', $naming->asHumanWords('createdAt'));
    }
}
