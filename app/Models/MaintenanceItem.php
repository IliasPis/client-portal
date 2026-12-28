<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One completed check of a maintenance log, see App\Enums\MaintenanceCheck. */
#[Fillable(['maintenance_log_id', 'item_key'])]
class MaintenanceItem extends Model {}
