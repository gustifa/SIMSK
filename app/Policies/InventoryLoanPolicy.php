<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\InventoryLoan;
use Illuminate\Auth\Access\HandlesAuthorization;

class InventoryLoanPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:InventoryLoan');
    }

    public function view(AuthUser $authUser, InventoryLoan $inventoryLoan): bool
    {
        return $authUser->can('View:InventoryLoan');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:InventoryLoan');
    }

    public function update(AuthUser $authUser, InventoryLoan $inventoryLoan): bool
    {
        return $authUser->can('Update:InventoryLoan');
    }

    public function delete(AuthUser $authUser, InventoryLoan $inventoryLoan): bool
    {
        return $authUser->can('Delete:InventoryLoan');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:InventoryLoan');
    }

    public function restore(AuthUser $authUser, InventoryLoan $inventoryLoan): bool
    {
        return $authUser->can('Restore:InventoryLoan');
    }

    public function forceDelete(AuthUser $authUser, InventoryLoan $inventoryLoan): bool
    {
        return $authUser->can('ForceDelete:InventoryLoan');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:InventoryLoan');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:InventoryLoan');
    }

    public function replicate(AuthUser $authUser, InventoryLoan $inventoryLoan): bool
    {
        return $authUser->can('Replicate:InventoryLoan');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:InventoryLoan');
    }

}