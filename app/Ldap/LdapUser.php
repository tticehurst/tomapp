<?php

namespace App\Ldap;

use LdapRecord\Models\ActiveDirectory\User;
use LdapRecord\Models\Model;

class LdapUser extends User
{
    /**
     * The object classes of the LDAP model.
     *
     * @var list<string>
     */
    public static array $objectClasses = [
        'top',
        'person',
        'organizationalPerson',
        'user',
    ];
}
