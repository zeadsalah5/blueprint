<?php

declare(strict_types=1);

namespace Finishing\Aftercare\Models;

use Finishing\Core\Concerns\HasUlid;
use Illuminate\Database\Eloquent\Model;

/** That a customer was asked for a review of a project. The unique project is what makes it once. */
class ReviewRequest extends Model
{
    use HasUlid;

    /** @var list<string> */
    protected $fillable = ['project_id'];
}
