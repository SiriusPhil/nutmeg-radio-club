<?php

namespace App\Http\Controllers\Posts;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Post $post)
    {
        $user = $request->user();
        abort_unless($post->canBeSeenBy($user) && $post->isLive() && $post->allow_comments, 403);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer'],
        ]);
        // Replies are one level deep: a reply to a reply joins its thread.
        $parent = isset($data['parent_id']) ? $post->comments()->find($data['parent_id']) : null;
        $comment = $post->comments()->create([
            'user_id' => $user->id,
            'parent_id' => $parent ? ($parent->parent_id ?? $parent->id) : null,
            'body' => trim($data['body']),
        ]);

        return redirect()->to(route('posts.show', $post).'#comment-'.$comment->id);
    }

    public function destroy(Request $request, Comment $comment)
    {
        abort_unless($comment->canBeDeletedBy($request->user()), 403);
        $post = $comment->post;
        $comment->delete();

        return redirect()->to(route('posts.show', $post).'#comments')->with('status', 'Comment removed.');
    }
}
