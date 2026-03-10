<?php

use App\Filament\Resources\NewsEmployees\Pages\ListNewsEmployee;
use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\News\Pages\EditNews;
use App\Filament\Resources\News\Pages\ListNews;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;

beforeEach(function () {
    $this->superAdmin = User::query()->where('email', 'admin@aitehub.test')->first();
    $this->manager = User::query()->where('email', 'manager@test.test')->first();
    $this->editor = User::query()->where('email', 'editor@test.test')->first();
});

test('manager can view list', function () {
    $this->actingAs($this->manager)
        ->livewire(ListNews::class)
        ->assertSuccessful()
        ->assertTableColumnHidden('company.name');
});

test('editor can view list', function () {
    $this->actingAs($this->editor)
        ->livewire(ListNews::class)
        ->assertSuccessful()
        ->assertTableColumnHidden('company.name');
});

test('manager can create', function () {
    $this->actingAs($this->manager)
        ->livewire(CreateNews::class)
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can create', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateNews::class)
        ->assertSuccessful();
});

test('editor can create new news', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateNews::class)
        ->fillForm([
            'news_category_id' => NewsCategory::where('company_id', 2)->valid()->pluck(
                'name',
                'id'
            )->keys()->first(),
            'title'      => fake()->text(100),
            'content'    => fake()->text,
            'start_date' => now()->toDatetimeString(),
            'active'     => true,
            'sort'       => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();
});

test('editor can edit owned news', function () {
    $ownedNews = News::factory()->newsCategory(
        NewsCategory::where('company_id', 2)->valid()->pluck(
            'name',
            'id'
        )->keys()->first()
    )->company(2)->create();
    $this->actingAs($this->manager)
        ->livewire(EditNews::class, ['record' => $ownedNews->id])
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can not edit not owned news', function () {
    $notOwnedNews = News::factory()->newsCategory(
        NewsCategory::where('company_id', 1)->valid()->pluck(
            'name',
            'id'
        )->keys()->first()
    )->company(1)->create();
    $this->actingAs($this->editor)
        ->livewire(EditNews::class, ['record' => $notOwnedNews->id]);
})->throws(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

test('editor can delete', function () {
    $this->actingAs($this->editor)
        ->livewire(ListNews::class)
        ->assertTableBulkActionExists('delete');
});

test('editor can create news with company owned and enabled category', function () {
    $this->actingAs($this->editor)
        ->livewire(CreateNews::class)
        ->assertFormFieldExists('news_category_id', function (Select $field): bool {
            return $field->getOptions() === NewsCategory::where('company_id', $this->editor->company_id)->valid(
            )->pluck('name', 'id')->toArray();
        });
});

test('editor can filter news with company owned and enabled category', function () {
    $categories = NewsCategory::where('company_id', 2)->valid()->pluck(
        'name',
        'id'
    )->keys();

    $news = News::factory()->company(2)->newsCategory($categories[0])->count(2)->create();

    $this->actingAs($this->editor)
        ->livewire(ListNews::class)
        ->assertCanSeeTableRecords($news);
});

test('super admin can view employee list', function () {
    $this->actingAs($this->superAdmin)
        ->livewire(ListNewsEmployee::class)
        ->assertSuccessful();
});

test('editor can view employee list', function () {
    $this->actingAs($this->editor)
        ->livewire(ListNewsEmployee::class)
        ->assertSuccessful()
        ->assertTableColumnHidden('company.name');
});

test('editor can edit owned employee news', function () {
    $ownedNews = News::factory()->newsCategory(
        NewsCategory::where('company_id', 2)->where('name', '團隊成員')->valid()->pluck(
            'name',
            'id'
        )->keys()->first()
    )->company(2)->create();
    $this->actingAs($this->manager)
        ->livewire(
            \App\Filament\Resources\NewsEmployees\Pages\EditNewsEmployee::class,
            ['record' => $ownedNews->id]
        )
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can view latest list', function () {
    $this->actingAs($this->editor)
        ->livewire(\App\Filament\Resources\NewsLatests\Pages\ListNewsLatest::class)
        ->assertSuccessful()
        ->assertTableColumnHidden('company.name');
});

test('editor can edit owned latest news', function () {
    $ownedNews = News::factory()->newsCategory(
        NewsCategory::where('company_id', 2)->where('name', '最新消息')->valid()->pluck(
            'name',
            'id'
        )->keys()->first()
    )->company(2)->create();
    $this->actingAs($this->manager)
        ->livewire(\App\Filament\Resources\NewsLatests\Pages\EditNewsLatest::class, ['record' => $ownedNews->id])
        ->assertFormFieldIsHidden('company_id')
        ->assertSuccessful();
});

test('editor can create new latest news', function () {
    $employeeNewsCategoryId = NewsCategory::query()->where('company_id', 2)
        ->where('name', '團隊成員')->get()->random(1)->first()->id;
    $employee = News::factory()->company(2)->newsCategory($employeeNewsCategoryId)->create();
    $this->actingAs($this->editor)
        ->livewire(\App\Filament\Resources\NewsLatests\Pages\CreateNewsLatest::class)
        ->fillForm([
            'news_category_id' => NewsCategory::where('company_id', 2)->valid()->pluck(
                'name',
                'id'
            )->keys()->first(),
            'title'      => fake()->text(100),
            'content'    => fake()->text,
            'start_date' => now()->toDatetimeString(),
            'extra'      => $employee->id,
            'active'     => true,
            'sort'       => 1,
        ])
        ->call('create')
        ->assertHasNoFormErrors();
});

test('manager & editor can not delete', function () {
    $model = News::factory()->company(2)->create();

    $this->actingAs($this->manager)
        ->livewire(EditNews::class, [
            'record' => $model->getRouteKey(),
        ])
        ->assertActionHidden(DeleteAction::class);

    $this->actingAs($this->editor)
        ->livewire(EditNews::class, [
            'record' => $model->getRouteKey(),
        ])
        ->assertActionHidden(DeleteAction::class);
});
