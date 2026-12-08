<?php

namespace App\Models\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class OrganizationSignatory extends Model
{
    use HasFactory;

    protected $connection = 'envsogo_main';
    protected $table = 'organization_signatories';

    protected $fillable = [
        'org_id_fk',
        'position_key',
        'position_title',
        'role_id',
        'user_id',
        'display_name',
        'signature_img',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'org_id_fk' => 'integer',
        'role_id' => 'integer',
        'user_id' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'org_id_fk', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }
}
