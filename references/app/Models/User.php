<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

use App\Models\UserRoleModel;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    static function unlockListuser($lock){
        $userList = self::get();

        $permitUserList = array();
        foreach($userList as $userKey => $user){
            $roles = json_decode($user->roles,true);
            $totalPermissions = array();

            if(is_array($roles)){
                foreach($roles as $v){
                    $role = UserRoleModel::select('permissions')->where('id', $v)->first();
                    if(isset($role->permissions)){
                        $rolePermission = json_decode($role->permissions,true);
                        $totalPermissions = array_merge($totalPermissions,$rolePermission);
                    }
                }
            }
            $finalPermissions = array_unique($totalPermissions);

            if(in_array($lock, $finalPermissions)){
                $permitUserList[] = $user;
            }
            unset($finalPermissions);
        }
        return $permitUserList;
    }

    function permissionKeys(){
        $roles = json_decode(Auth::user()->roles,true);
        $totalPermissions = array();
        if(is_array($roles)){
            foreach($roles as $v){
                $role = UserRoleModel::select('permissions')->where('id', $v)->first();
                if(isset($role->permissions)){
                    $rolePermission = json_decode($role->permissions,true);
                    $totalPermissions = array_merge($totalPermissions,$rolePermission);
                }
            }
        }
        $finalPermissions = array_unique($totalPermissions);
        return $finalPermissions;
    }

    function unlock($lock){
        $result =false;
        $bunchOfKeys = $this->permissionKeys();
        $result = in_array($lock,$bunchOfKeys);
        return $result;
    }
    function unlockOneOfLocks($locks){
        $result =false;
        $bunchOfKeys = $this->permissionKeys();
        foreach($locks as $lock){
            $result = in_array($lock,$bunchOfKeys);
            if($result){
                break;
            }
        }
        return $result;
    }
    function unlocksAllOfLocks($locks){
        $result =false;
        foreach($locks as $lock){
            $bunchOfKeys = $this->permissionKeys();
            $result = in_array($lock,$bunchOfKeys);
        }
        return $result;
    }
}
