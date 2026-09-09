<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property int $id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int $access_inventory
 * @property int $access_tickets
 * @property int $access_admin
 * @property int $user_id
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel whereAccessAdmin($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel whereAccessInventory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel whereAccessTickets($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|AccessLevel whereUserId($value)
 */
	class AccessLevel extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $domain_name
 * @property string $ip_address
 * @property string $username
 * @property string $password
 * @property int|null $updated_by
 * @property int $port
 * @property int $skip_certificate_verification
 * @property bool $use_tls
 * @property bool $use_starttls
 * @property string $directory_type
 * @property-read mixed $dns_domain
 * @property-read \App\Models\User|null $updatedBy
 * @method static \Database\Factories\DomainControllerFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereDirectoryType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereDomainName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereIpAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController wherePort($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereSkipCertificateVerification($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereUpdatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereUseStarttls($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereUseTls($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DomainController whereUsername($value)
 */
	class DomainController extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $log_content
 * @property int|null $actor_id
 * @property int|null $target_room_id
 * @property int|null $target_user_id
 * @property string $action
 * @property bool $ldap
 * @property string|null $ip_address
 * @property-read \App\Models\User|null $actor
 * @property-read \App\Models\Room|null $room
 * @property-read \App\Models\User|null $targetUser
 * @method static \Database\Factories\LogFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereAction($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereActorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereIpAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereLdap($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereLogContent($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereTargetRoomId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereTargetUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Log whereUpdatedAt($value)
 */
	class Log extends \Eloquent {}
}

namespace App\Models{
/**
 * @property string $key
 * @property string $value
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Meta whereValue($value)
 */
	class Meta extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int $created_by
 * @property string $room_name
 * @property string|null $room_description
 * @property bool $room_active
 * @property string|null $room_dn
 * @property-read \App\Models\User $createdBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $managedBy
 * @property-read int|null $managed_by_count
 * @method static \Database\Factories\RoomFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereRoomActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereRoomDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereRoomDn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereRoomName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Room whereUpdatedAt($value)
 */
	class Room extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int $created_by
 * @property int $room_id
 * @property int $user_id
 * @property-read \App\Models\Room $room
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager whereRoomId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RoomManager whereUserId($value)
 */
	class RoomManager extends \Eloquent {}
}

namespace App\Models{
/**
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string $key
 * @property string $value
 * @property int|null $updated_by
 * @property string|null $valid_entries
 * @property-read \App\Models\User|null $updatedBy
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereUpdatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereValidEntries($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereValue($value)
 */
	class Setting extends \Eloquent {}
}

namespace App\Models{
/**
 * @property-read AccessLevel|null $accessLevel
 * @property int $id
 * @property string $name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $profile_icon
 * @property \Illuminate\Support\Carbon|null $logged_in_at
 * @property int|null $updated_by
 * @property int $ldap
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Room> $managedRooms
 * @property-read int|null $managed_rooms_count
 * @property-read \Illuminate\Notifications\DatabaseNotificationCollection<int, \Illuminate\Notifications\DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read User|null $updatedBy
 * @property-read \Illuminate\Database\Eloquent\Collection<int, User> $updatedUsers
 * @property-read int|null $updated_users_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereLdap($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereLoggedInAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereProfileIcon($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedBy($value)
 */
	class User extends \Eloquent {}
}

