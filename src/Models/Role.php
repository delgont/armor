<?php
/**
 * Delgont Armor (https://delgont.co.ug).
 *
 * @link https://github.com/delgont/armor source repository
 *
 * @copyright Copyright (c) 2026. Delgont Technologies Co. Ltd (https://delgont.co.ug)
 *
 * @license https://www.elastic.co/licensing/elastic-license
 */


namespace Delgont\Armor\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


use Delgont\Armor\Concerns\ModelHasPermissions;

use Delgont\Armor\Models\Permission;
use Delgont\Armor\Models\RoleGroup;
use Delgont\Armor\Contracts\Role as RoleContract;
    use Delgont\Armor\Support\PermissionCache;

use Illuminate\Support\Str;


class Role extends Model
{
    use \Delgont\Armor\Models\Concerns\HasTablePrefix;

    use ModelHasPermissions;

    protected $fillable = ['name', 'description'];

    protected static function booted()
    {
        static::creating(function ($role) {

            if (! $role->uuid) {
                $role->uuid = (string) Str::uuid();
            }
        });
        static::deleted(fn () => app(PermissionCache::class)->flushAll());

    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, static::prefixedTable('role_has_permissions'), 'role_id', 'permission_id')
            ->withTimestamps();
    }


    /**
     * Get the group to which the role belongs to
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function group() : BelongsTo
    {
        return $this->belongsTo(RoleGroup::class, 'role_group_id');
    }

    /**
     * Get roles|role of specific group.
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOfGroup($query, $group)
    {
        return $query->whereHas('group', function($groupQuery) use ($group){
            (is_int($group)) ? $groupQuery->whereId($group) : $groupQuery->whereName($group);
        });
    }

}