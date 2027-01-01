<?php

declare(strict_types=1);

namespace Finishing\Content\Filament\Resources\Pages;

use Filament\Resources\Pages\CreateRecord;
use Finishing\Content\Actions\SavePost;
use Finishing\Content\Filament\Resources\PostResource;
use Finishing\Content\Models\Post;
use Illuminate\Database\Eloquent\Model;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(SavePost::class)->handle(new Post, $data);
    }
}
