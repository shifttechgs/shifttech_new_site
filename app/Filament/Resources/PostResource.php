<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Str;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;
    protected static ?string $navigationIcon  = 'heroicon-o-newspaper';
    protected static ?string $navigationGroup = 'Website';
    protected static ?string $navigationLabel = 'Blog Posts';
    protected static ?int    $navigationSort  = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('title')
                    ->required()->live(onBlur: true)->columnSpanFull()
                    ->afterStateUpdated(fn (Forms\Set $set, ?string $state) => $set('slug', Str::slug($state))),

                Forms\Components\TextInput::make('slug')
                    ->required()->unique(ignoreRecord: true)
                    ->helperText('Used in the URL: /blog/your-slug'),

                Forms\Components\Select::make('category')
                    ->options(array_combine(Post::CATEGORIES, Post::CATEGORIES))
                    ->default('Engineering')->required(),

                Forms\Components\TextInput::make('author_name')->default('Prosper')->required(),

                Forms\Components\DateTimePicker::make('published_at')->default(now()),

                Forms\Components\Textarea::make('excerpt')
                    ->rows(2)->maxLength(500)->columnSpanFull()
                    ->helperText('Shown in the blog list and used as the meta description if none is set below.'),

                Forms\Components\RichEditor::make('body')
                    ->required()->columnSpanFull()
                    ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'h2', 'h3', 'blockquote', 'codeBlock', 'redo', 'undo']),

                Forms\Components\FileUpload::make('cover_image')
                    ->image()->disk('public')->directory('blog')
                    ->helperText('Optional — leave blank to use the generated cover art for this category.'),

                Forms\Components\TextInput::make('meta_title')
                    ->label('Meta title')->maxLength(191)->columnSpanFull()
                    ->helperText('Optional — the full <title> for search results. Leave blank to use "Post title | ShiftTech Insights".'),

                Forms\Components\TextInput::make('meta_description')->maxLength(191)->columnSpanFull(),

                Forms\Components\Toggle::make('is_published')->label('Published')->default(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->weight(FontWeight::SemiBold)
                    ->description(fn (Post $record) => $record->slug)
                    ->searchable()->limit(50),

                Tables\Columns\TextColumn::make('category')
                    ->badge()->color('gray'),

                // what a visitor sees: a ticked "published" box with a future date is not live yet
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->getStateUsing(fn (Post $record) => static::statusOf($record))
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Live'      => 'success',
                        'Scheduled' => 'warning',
                        default     => 'gray',
                    })
                    ->description(fn (Post $record) => static::statusOf($record) === 'Scheduled'
                        ? 'Goes live ' . $record->published_at->format('j M, H:i')
                        : null),

                Tables\Columns\TextColumn::make('published_at')
                    ->date()->sortable()
                    ->since()->color('gray')
                    ->size(Tables\Columns\TextColumn\TextColumnSize::ExtraSmall),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')->since()->color('gray')
                    ->size(Tables\Columns\TextColumn\TextColumnSize::ExtraSmall),
            ])
            ->filters([
                SelectFilter::make('category')->options(array_combine(Post::CATEGORIES, Post::CATEGORIES)),
                SelectFilter::make('status')
                    ->options(['Live' => 'Live', 'Scheduled' => 'Scheduled', 'Draft' => 'Draft'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'Live'      => $query->where('is_published', true)->where('published_at', '<=', now()),
                        'Scheduled' => $query->where('is_published', true)->where('published_at', '>', now()),
                        'Draft'     => $query->where('is_published', false),
                        default     => $query,
                    }),
            ])
            ->actions([
                static::publishNowAction(Tables\Actions\Action::class)->button()->size('sm'),
                Tables\Actions\EditAction::make()->iconButton()->tooltip('Edit'),
            ])
            ->defaultSort('published_at', 'desc')
            ->striped();
    }

    /** Live, Scheduled or Draft, by the same rule the public blog uses (Post::scopePublished). */
    public static function statusOf(Post $record): string
    {
        if (! $record->is_published) {
            return 'Draft';
        }

        return $record->published_at && $record->published_at->isFuture() ? 'Scheduled' : 'Live';
    }

    /**
     * Puts a draft or scheduled post live immediately. Shown only while the post is
     * not yet visible on the site (a draft, or published_at still in the future).
     * Goes through update(), so PostObserver still pings IndexNow.
     *
     * Takes the action class so the list row (Tables\Actions\Action) and the edit
     * page header (Filament\Actions\Action) share one definition.
     */
    public static function publishNowAction(string $actionClass)
    {
        return $actionClass::make('publishNow')
            ->label('Publish now')
            ->icon('heroicon-m-rocket-launch')
            ->color('success')
            ->visible(fn (Post $record) => ! $record->is_published || $record->published_at?->isFuture())
            ->requiresConfirmation()
            ->modalHeading('Publish this post now?')
            ->modalDescription(fn (Post $record) => "\"{$record->title}\" goes live on the blog straight away.")
            ->modalSubmitActionLabel('Publish now')
            ->action(function (Post $record) {
                $record->update(['is_published' => true, 'published_at' => now()]);

                \Filament\Notifications\Notification::make()
                    ->title('Published')
                    ->body('It is live at /blog/' . $record->slug)
                    ->success()
                    ->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit'   => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
