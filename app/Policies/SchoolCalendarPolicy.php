<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SchoolCalendar;
use Illuminate\Auth\Access\HandlesAuthorization;

class SchoolCalendarPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SchoolCalendar');
    }

    public function view(AuthUser $authUser, SchoolCalendar $schoolCalendar): bool
    {
        return $authUser->can('View:SchoolCalendar');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SchoolCalendar');
    }

    public function update(AuthUser $authUser, SchoolCalendar $schoolCalendar): bool
    {
        return $authUser->can('Update:SchoolCalendar');
    }

    public function delete(AuthUser $authUser, SchoolCalendar $schoolCalendar): bool
    {
        return $authUser->can('Delete:SchoolCalendar');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SchoolCalendar');
    }

    public function restore(AuthUser $authUser, SchoolCalendar $schoolCalendar): bool
    {
        return $authUser->can('Restore:SchoolCalendar');
    }

    public function forceDelete(AuthUser $authUser, SchoolCalendar $schoolCalendar): bool
    {
        return $authUser->can('ForceDelete:SchoolCalendar');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SchoolCalendar');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SchoolCalendar');
    }

    public function replicate(AuthUser $authUser, SchoolCalendar $schoolCalendar): bool
    {
        return $authUser->can('Replicate:SchoolCalendar');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SchoolCalendar');
    }

}