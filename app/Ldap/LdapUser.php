<?php

namespace App\Ldap;

use App\Models\DomainController;
use Illuminate\Contracts\Auth\Authenticatable;
use LdapRecord\Models\Concerns\CanAuthenticate;
use LdapRecord\Models\Model;
use LdapRecord\Query\Model\Builder;

class LdapUser extends Model implements Authenticatable
{
    use CanAuthenticate;

    /** @var string[] */
    public static array $objectClasses = [];

    protected static function boot(): void
    {
        parent::boot();

        $type = DomainController::value('directory_type');

        static::$objectClasses = ($type === 'openldap')
            ? ['inetOrgPerson']
            : ['top', 'person', 'organizationalPerson', 'user'];

        if ($type === 'openldap') {
            static::addGlobalScope('operational_attributes', function (Builder $query) {
                $query->addSelect(['*', 'entryuuid']);
            });
        } else {
            static::addGlobalScope('is_person', function (Builder $query) {
                $query->where('objectCategory', '=', 'person');
            });
        }
    }

    public function getStableIdentifier(): ?string
    {
        if (DomainController::value('directory_type') === 'activedirectory') {
            return $this->getConvertedGuid($this->getFirstAttribute('objectguid'));
        }

        $identifier = $this->getFirstAttribute('entryuuid');

        return is_scalar($identifier) ? (string) $identifier : null;
    }
}
