<?php

namespace App\Ldap;

use App\Models\Meta;
use Illuminate\Contracts\Auth\Authenticatable;
use LdapRecord\Models\Concerns\CanAuthenticate;
use LdapRecord\Models\Model;
use LdapRecord\Query\Model\Builder;

class LdapUser extends Model implements Authenticatable
{
    /**
     * The object classes of the LDAP model.
     */
    use CanAuthenticate;

    /** @var string[] */
    public static array $objectClasses = [];

    protected static function boot(): void
    {
        parent::boot();

        $type = Meta::get('directory_type', app()->environment('testing') ? 'openldap' : 'activedirectory');

        static::$objectClasses = ($type === 'openldap')
            ? ['inetOrgPerson']
            : ['top', 'person', 'organizationalPerson', 'user'];

        if ($type !== 'openldap') {
            static::addGlobalScope('is_person', function (Builder $query) {
                $query->where('objectCategory', '=', 'person');
            });
        }
    }
}
