<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Post;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Carbon\Carbon;

class ResidentAnnouncementController extends Controller
{
    /**
     * Display announcements for residents (VIEW ONLY — cannot add)
     */
    public function index()
    {
        Log::info('🔵 ResidentAnnouncementController@index called');
        
        try {
            $authUser = Auth::user();
            Log::info('Auth User:', [
                'id' => $authUser->user_id ?? 'null',
                'name' => $authUser->name ?? 'null'
            ]);

            // Residents see ONLY approved announcements
            $posts = Post::with('author')
                ->where('section', 'Announcement')
                ->where('status', 'Approved')
                ->orderBy('created_at', 'desc')
                ->get();

            Log::info('Announcements fetched for residents:', ['count' => $posts->count()]);

            $formattedPosts = $posts->map(function ($post) {
                $authorName = 'Unknown User';
                $authorAvatar = '/assets/DEFAULT.jpg';
                $authorRole = 'Official';

                if ($post->author) {
                    $authorName = $post->author->name ?? 'Unknown User';
                    $authorAvatar = $post->author->avatar ?? '/assets/DEFAULT.jpg';

                    $roleMap = [
                        1 => 'Resident',
                        2 => 'Barangay Captain',
                        3 => 'Barangay Secretary',
                        4 => 'Barangay Treasurer',
                        5 => 'Barangay Kagawad',
                        6 => 'Sangguniang Kabataan Chairman',
                        7 => 'Sangguniang Kabataan Kagawad',
                        9 => 'System Admin',
                    ];

                    $authorRole = $roleMap[$post->author->fk_role_id ?? 1] ?? 'Official';
                }

                $createdAt = $post->created_at ? Carbon::parse($post->created_at) : now();

                $title = $post->content ? substr($post->content, 0, 50) : 'Untitled Announcement';
                if (strlen($post->content ?? '') > 50) $title .= '...';

                $images = [];
                if (!empty($post->image_path)) {
                    $images[] = asset('storage/' . $post->image_path);
                }

                return [
                    'id' => $post->post_id,
                    'author' => $authorName,
                    'avatar' => $authorAvatar,
                    'role' => $authorRole,
                    'tags' => ['Announcement'],
                    'date' => $createdAt->toISOString(),
                    'time' => $createdAt->format('g:i A'),
                    'title' => $title,
                    'content' => $post->content ?? '',
                    'images' => $images,
                    'video_path' => $post->video_path,
                    'likes' => 0,
                    'dislikes' => 0,
                    'comments' => 0,
                    'userLiked' => false,
                    'userDisliked' => false,
                    'commentsList' => [],
                ];
            });

            Log::info('Formatted announcements for residents:', [
                'count' => $formattedPosts->count()
            ]);

            return Inertia::render('User/Resident/R_Announcement', [
                'posts' => $formattedPosts->values()->toArray(),
                'canAddPost' => false, // 🔒 Residents cannot add announcements
                'auth' => [
                    'user' => $authUser ? [
                        'user_id' => $authUser->user_id,
                        'name' => $authUser->name,
                        'avatar' => $authUser->avatar ?? '/assets/DEFAULT.jpg',
                        'role' => $authUser->role ?? 'Resident',
                        'fk_role_id' => $authUser->fk_role_id ?? 1,
                    ] : null
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('❌ ERROR in ResidentAnnouncementController@index: '.$e->getMessage());
            Log::error('Stack trace: '.$e->getTraceAsString());

            return Inertia::render('User/Resident/R_Announcement', [
                'posts' => [],
                'canAddPost' => false, // still false
                'error' => $e->getMessage()
            ]);
        }
    }
}