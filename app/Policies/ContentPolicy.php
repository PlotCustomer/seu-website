<?php

namespace App\Policies;

use App\Models\Content;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ContentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Content $content): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Content $content): Response
    {
        if (! $content->isEditable()) {
            return Response::deny('Only draft or rejected content can be changed.');
        }

        if ($content->created_by !== $user->id) {
            return Response::deny('Only the author can change this content.');
        }

        return Response::allow();
    }

    public function delete(User $user, Content $content): Response
    {
        if (! $content->isEditable()) {
            return Response::deny('Only draft or rejected content can be deleted.');
        }

        if ($content->created_by !== $user->id) {
            return Response::deny('Only the author can delete this content.');
        }

        return Response::allow();
    }

    public function submit(User $user, Content $content): Response
    {
        return $this->update($user, $content);
    }
}
