<?php
/**
 * Delgont Armor
 *
 * @link      https://github.com/delgont/armor
 * @copyright Copyright (c) 2024 - Present Delgont Technologies Co. Ltd
 * @license   MIT License (https://opensource.org/licenses/MIT)
 *
 */

namespace Delgont\Armor\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

use Delgont\Armor\Models\Permission;
use Delgont\Armor\Exceptions\PermissionDoesNotExist;
use Illuminate\Support\Facades\Cache;
use Delgont\Armor\Support\PermissionCache;

trait ModelHasPermissions
{

    protected ?array $armorPermissionSet = null;

    protected function permissionCache(): PermissionCache
    {
        return app(PermissionCache::class);
    }

     /**
     * Get the cache store for permissions.
     * safe to remove in veriosn 1.13.0
     * @return \Illuminate\Contracts\Cache\Repository
     */
    protected function getCacheStore()
    {
        $cacheStore = config('armor.cache_store', 'file');
        return Cache::store($cacheStore);
    }


    public static function bootHasPermissions()
    {
        static::deleting(function ($model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }
            $model->permissions()->detach();
        });
    }

    public static function bootModelHasPermissions()
    {
        static::deleting(function ($model) {
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->permissions()->detach();
            $model->invalidatePermissionCache();
        });
    }


    /**
     * Get the permission cache prefix based on the model type.
     * Safe to delete
     */
    protected function getPermissionCachePrefix(): string
    {
        // Get the class name without the namespace
        $className = class_basename($this);

        // Extract the last word in the class name
        $lastWord = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $className));

        return $lastWord . '_permission_';
    }

  /**
     * Kept public for backward compatibility. The argument is now ignored,
     * because the whole set is invalidated at once.
     */
    public function invalidatePermissionCache($permissions = null)
    {
        $this->armorPermissionSet = null;

        if ($this->exists) {
            $this->permissionCache()->flush($this);
        }
    }
    /**
     * A model may have multiple permissions.
     */
    public function permissions() : BelongsToMany
    {
        return $this->morphToMany(Permission::class, 'model', Permission::prefixedTable('model_has_permissions'), 'model_id', 'permission_id');
    }

     /**
     * Determine if the model has, via roles, the given permission.
     *
     * @param \Delgont\Armor\Contracts\Permission $permission
     *
     * @return bool
     */
    public function hasPermissionViaRole() : string
    {
        return 'hello';
    }

    /**
     * Determine if the model has the given permission.
     *
     * @return bool
     * @throws PermissionDoesNotExist
     */
    public function hasPermission($permission) : bool
    {
        if (is_string($permission)) {
            $permission = Permission::whereName($permission)->first();
        }else{
            //Permission not found
        }

        return $this->permissions->contains('name', $permission->name);
    }
    
    /**
     * The names of every permission this model holds directly.
     */
    public function permissionNames(): array
    {
        if (! $this->exists) {
            return $this->permissions()->pluck('name')->all(); // unsaved model: never cache
        }

        return $this->armorPermissionSet ??= $this->permissionCache()->remember(
            $this,
            fn () => $this->permissions()->pluck('name')->all()
        );
    }

    public function givePermissionTo(...$permissions)
    {
        if(!$permissions){
            return $this;
        }
        $permissions = collect($permissions)->flatten()->reduce(function($array, $permission){

            // Initialize arrays for IDs and names if they don't exist
            if (!isset($array['ids'])) {
                $array['ids'] = [];
            }
            if (!isset($array['names'])) {
                $array['names'] = [];
            }
            if(is_string($permission)){
                $permissionModel = Permission::whereName($permission)->first();
                if ($permissionModel) {
                   // Store permission ID and name
                    $array['ids'][] = $permissionModel->id;
                    $array['names'][] = $permissionModel->name;
                } else {
                    throw PermissionDoesNotExist::create($permission);
                }
            } elseif ($permission instanceof Permission) {
                // Store permission ID and name
                $array['ids'][] = $permission->id;
                $array['names'][] = $permission->name;
            } else {
                // Handle case when permission is not found
                throw new \InvalidArgumentException('Invalid permission type.');
            }

            return $array;
        }, []);

        $model = $this->getModel();

        if ($model->exists && array_key_exists('ids', $permissions)) {
            $this->permissions()->sync($permissions['ids'], false);

            // Trigger the PermissionGranted event
            foreach ($permissions['ids'] as $permissionId) {
                $permission = Permission::find($permissionId);
                $group = $permission->group ?? null;

                event(new \Delgont\Armor\Events\PermissionGranted($this, $permission, $group));
            }
        }

        //Remove permissions from cache
        if (array_key_exists('names', $permissions)) {
            # code...
            $this->invalidatePermissionCache($permissions['names']);

        }

        return $this;
    }


    public function withdrawPermissionsTo(...$permissions)
    {
        // Flatten the permissions to handle array of permissions
        $permissions = collect($permissions)->flatten()->reduce(function($array, $permission) {
             // Initialize arrays for IDs and names if they don't exist
             if (!isset($array['ids'])) {
                $array['ids'] = [];
            }
            if (!isset($array['names'])) {
                $array['names'] = [];
            }

            if (is_string($permission)) {
                $permissionModel = Permission::whereName($permission)->first();
                if ($permissionModel) {
                    $array['ids'][] = $permissionModel->id;
                    $array['names'][] = $permissionModel->name;
                } else {
                    throw PermissionDoesNotExist::create($permission);
                }
            } elseif ($permission instanceof Permission) {
                $array['ids'][] = $permission->id;
                $array['names'][] = $permission->name;
            } else {
                // Handle case when permission is not found
                throw new \InvalidArgumentException('Invalid permission type.');
            }
            return $array;
        }, []);

        // Check if the model exists and withdraw the permissions
        $model = $this->getModel();
        if ($model->exists) {
            $this->permissions()->detach($permissions['ids']);
        }

        // Invalidate cache for the withdrawn permissions
        $this->invalidatePermissionCache($permissions['names']);

        return $this;
    }



    public function hasPermissionTo($permission): bool
    {
        if (! is_string($permission)) {
            throw new \InvalidArgumentException('Invalid permission type.');
        }

        if (in_array($permission, $this->permissionNames(), true)) {
            return true;
        }

        if (! $this->permissionCache()->permissionExists($permission)) {
            throw PermissionDoesNotExist::create($permission);
        }

        return false;
    }

    /**
     * An alias to hasPermissionTo(), but avoids throwing an exception.
     *
     * @param string|int|\Delgont\Armor\Contracts\Permission $permission
     * @param string|null $guardName
     *
     * @return bool
     */
    public function checkPermissionTo($permission, $guardName = null): bool
    {
        try {
            return $this->hasPermissionTo($permission, $guardName);
        } catch (PermissionDoesNotExist $e) {
            return false;
        }
    }


    /**
     * Remove all current permissions and set the given ones.
     *
     * @param string|int|array
     *
     * @return $this
     */
    public function syncPermissions(...$permissions)
    {
         // Normalize: if the first argument is an array, flatten it
        if (count($permissions) === 1 && is_array($permissions[0])) {
            $permissions = $permissions[0];
        }

        // Detach existing permissions
        $this->permissions()->detach();

        // Invalidate cache for each permission
        $this->invalidatePermissionCache($permissions);

        // Re-attach permissions
        return $this->givePermissionTo(...$permissions);
    }

     /**
     * Determine if the model has any of the given permissions.
     *
     * @return bool
     */
    public function hasAnyPermission(...$permissions): bool
    {
        $permissions = collect($permissions)->flatten();

        foreach ($permissions as $permission) {
            if ($this->checkPermissionTo($permission)) {
                return true;
            }
        }

        return false;
    }

}

