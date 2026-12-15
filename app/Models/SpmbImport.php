<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpmbImport extends Model
{
    protected $fillable = [
        'applicant_id',
        'nomor_pendaftaran',
        'student_id',
        'imported_by',
    ];
}
