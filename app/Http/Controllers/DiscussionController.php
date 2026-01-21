<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Post;
use App\Models\TagsModel;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DiscussionController extends Controller
{
    public function index()
    {
        Log::info('🔵 DiscussionController@index called');

        try {
            $authUser = Auth::user();
            Log::info('Auth User:', [
                'id' => $authUser->user_id ?? 'null',
                'name' => $authUser->name ?? 'null'
            ]);

            // Fetch posts with tags + author
            $posts = Post::with(['author', 'tags'])
                ->where('section', 'Discussion')
                ->orderBy('created_at', 'desc')
                ->get();

            Log::info('Posts fetched:', ['count' => $posts->count()]);

            $formattedPosts = $posts->map(function ($post) {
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

                $authorRole = $roleMap[$post->author->fk_role_id ?? 1] ?? 'Resident';

                $createdAt = $post->created_at ?? now();

                $title = strlen($post->content) > 50
                    ? substr($post->content, 0, 50) . '...'
                    : ($post->content ?: 'Untitled Post');

                $images = [];
                if (!empty($post->image_content)) {
                    // image_content stores the path in storage (e.g., posts/xxx.jpg)
                    $images[] = asset('storage/' . $post->image_content);
                }

                return [
                    'id' => $post->post_id,
                    'author' => $authorName,
                    'avatar' => $authorAvatar,
                    'role' => $authorRole,
                    'tags' => $post->tags->pluck('tag_name')->toArray(),
                    'date' => Carbon::parse($createdAt)->toISOString(),
                    'time' => Carbon::parse($createdAt)->format('g:i A'),
                    'title' => $title,
                    'content' => $post->content,
                    'images' => $images,
                    'video_content' => $post->video_content,
                    'likes' => 0,
                    'dislikes' => 0,
                    'comments' => 0,
                    'userLiked' => false,
                    'userDisliked' => false,
                    'commentsList' => [],
                ];
            });

            return Inertia::render('User/Resident/R_Discussion', [
                'posts' => $formattedPosts->values()->toArray(),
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
            Log::error('❌ ERROR in index: ' . $e->getMessage());
            return Inertia::render('User/Resident/R_Discussion', [
                'posts' => [],
                'auth' => ['user' => $authUser ?? null],
                'error' => $e->getMessage()
            ]);
        }
    }

    public function create()
    {
        Log::info('🔵 DiscussionController@create called');

        try {
            $tags = TagsModel::orderBy('tag_name', 'asc')->get();

            Log::info('Tags fetched:', ['count' => $tags->count()]);

            return Inertia::render('User/Resident/R_Discussion_AddPost', [
                'availableTags' => $tags->toArray()
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching tags: ' . $e->getMessage());

            return Inertia::render('User/Resident/R_Discussion_AddPost', [
                'availableTags' => []
            ]);
        }
    }

    public function store(Request $request)
    {
        Log::info('🔵 DiscussionController@store called', $request->all());

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
            'tag_ids' => ['required', 'array', 'min:1'],
            'tag_ids.*' => ['integer', 'exists:tags,tag_id'],
            'image' => ['nullable', 'file', 'image', 'max:5120'],
            'video_content' => ['nullable', 'string'],
        ]);

        try {
            $userId = Auth::id();
            if (!$userId) {
                return redirect()->back()->with('error', 'You must be logged in to post.');
            }

            $post = new Post();
            $post->fk_post_author_id = $userId;
            $post->section = 'Discussion';
            $post->content = $validated['content'];

            // Image upload -> store path in image_content
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('posts', 'public');
                $post->image_content = $path;
            }

            $post->video_content = $request->input('video_content', null);
            $post->is_poll = $request->boolean('is_poll') ? 1 : 0;
            $post->is_reported = 0;

            $post->save();

            // Attach tags
            if (!empty($validated['tag_ids'])) {
                $post->tags()->sync($validated['tag_ids']);

                Log::info('✅ Post created with tags', [
                    'post_id' => $post->post_id,
                    'tag_ids' => $validated['tag_ids']
                ]);
            }

            return redirect()->route('discussion_resident')
                ->with('success', 'Post published successfully!');

        } catch (\Exception $e) {
            Log::error('❌ Exception in store: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage())
                ->withInput();
        }
    }

    

    // Announcement

    public function announcement()
    {
        Log::info('🔵 DiscussionController@index called');

        try {
            $authUser = Auth::user();
            Log::info('Auth User:', [
                'id' => $authUser->user_id ?? 'null',
                'name' => $authUser->name ?? 'null'
            ]);

            // Fetch posts with tags + author
            $posts = Post::with(['author', 'tags'])
                ->where('section', 'Announcement')
                ->orderBy('created_at', 'desc')
                ->get();

            Log::info('Posts fetched:', ['count' => $posts->count()]);

            $formattedPosts = $posts->map(function ($post) {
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

                $authorRole = $roleMap[$post->author->fk_role_id ?? 1] ?? 'Resident';

                $createdAt = $post->created_at ?? now();

                $title = strlen($post->content) > 50
                    ? substr($post->content, 0, 50) . '...'
                    : ($post->content ?: 'Untitled Post');

                $images = [];
                if (!empty($post->image_content)) {
                    // image_content stores the path in storage (e.g., posts/xxx.jpg)
                    $images[] = asset('storage/' . $post->image_content);
                }

                return [
                    'id' => $post->post_id,
                    'author' => $authorName,
                    'avatar' => $authorAvatar,
                    'role' => $authorRole,
                    'tags' => $post->tags->pluck('tag_name')->toArray(),
                    'date' => Carbon::parse($createdAt)->toISOString(),
                    'time' => Carbon::parse($createdAt)->format('g:i A'),
                    'title' => $title,
                    'content' => $post->content,
                    'images' => $images,
                    'video_content' => $post->video_content,
                    'likes' => 0,
                    'dislikes' => 0,
                    'comments' => 0,
                    'userLiked' => false,
                    'userDisliked' => false,
                    'commentsList' => [],
                    
                ];
            });

            return Inertia::render('User/Resident/R_Announcement', [
                'posts' => $formattedPosts->values()->toArray(),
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
            Log::error('❌ ERROR in index: ' . $e->getMessage());
            return Inertia::render('User/Resident/R_Announcement', [
                'posts' => [],
                'auth' => ['user' => $authUser ?? null],
                'error' => $e->getMessage()
            ]);
        }
    }

    public function OffiCreate()
    {
        Log::info('🔵 DiscussionController@create called');

        try {
            $tags = TagsModel::orderBy('tag_name', 'asc')->get();

            return Inertia::render('User/Employee/E_Announcement_AddPost', [
                'availableTags' => $tags->toArray(),
                'auth' => [
                    'user' => Auth::user() ? [
                        'user_id' => Auth::user()->user_id,
                        'name' => Auth::user()->name,
                        'avatar' => Auth::user()->avatar ?? '/assets/DEFAULT.jpg',
                        'fk_role_id' => Auth::user()->fk_role_id ?? 2,
                    ] : null,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching tags: ' . $e->getMessage());
            return Inertia::render('User/Employee/E_Announcement_AddPost', [
                'availableTags' => [],
                'auth' => ['user' => Auth::user() ?? null],
            ]);
        }
    }

    public function announce()
    {
        Log::info('🔵 DiscussionController@create called');

        try {
            $tags = TagsModel::orderBy('tag_name', 'asc')->get();

            return Inertia::render('User/Employee/E_Announcement_AddPost', [
                'availableTags' => $tags->toArray(),
                'auth' => [
                    'user' => Auth::user() ? [
                        'user_id' => Auth::user()->user_id,
                        'name' => Auth::user()->name,
                        'avatar' => Auth::user()->avatar ?? '/assets/DEFAULT.jpg',
                        'fk_role_id' => Auth::user()->fk_role_id ?? 2,
                    ] : null,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching tags: ' . $e->getMessage());
            return Inertia::render('User/Employee/E_Announcement_AddPost', [
                'availableTags' => [],
                'auth' => ['user' => Auth::user() ?? null],
            ]);
        }
    }

    public function AnnounceStore(Request $request)
    {
        Log::info('🔵 DiscussionController@store called', $request->all());

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
            'tag_ids' => ['required', 'array', 'min:1'],
            'tag_ids.*' => ['integer', 'exists:tags,tag_id'],
            'image' => ['nullable', 'file', 'image', 'max:5120'],
            'video_content' => ['nullable', 'string'],
        ]);

        try {
            $userId = Auth::id();
            if (!$userId) {
                return redirect()->back()->with('error', 'You must be logged in to post.');
            }

            $post = new Post();
            $post->fk_post_author_id = $userId;
            $post->section = 'Announcement';
            $post->content = $validated['content'];

            // Image upload -> store path in image_content
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('posts', 'public');
                $post->image_content = $path;
            }

            $post->video_content = $request->input('video_content', null);
            $post->is_poll = $request->boolean('is_poll') ? 1 : 0;
            $post->is_reported = 0;

            $post->save();

            // Attach tags
            if (!empty($validated['tag_ids'])) {
                $post->tags()->sync($validated['tag_ids']);

                Log::info('✅ Post created with tags', [
                    'post_id' => $post->post_id,
                    'tag_ids' => $validated['tag_ids']
                ]);
            }

            return redirect()->route('announcement_employee')
                ->with('success', 'Post published successfully!');

        } catch (\Exception $e) {
            Log::error('❌ Exception in store: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function announcementShow($id)
    {
        Log::info('🔵 DiscussionController@announcementShow called', ['id' => $id]);

        try {
            $authUser = Auth::user();

            // fetch the single announcement post, with author/tags
            $post = Post::with(['author', 'tags'])
                ->where('post_id', $id)
                ->where('section', 'Announcement')
                ->first();

            if (!$post) {
                Log::warning('Announcement not found', ['id' => $id]);
                // fallback: redirect to announcements index (or render empty)
                return redirect()->route('announcement_employee')->with('error', 'Announcement not found.');
            }

            // format single post (same mapping as announcement())
            $roleMap = [
                1 => 'Resident',
                2 => 'Barangay Captain',
                3 => 'Barangay Secretary',
                4 => 'Barangay Treasurer',
                5 => 'Barangay Kagawad',
                6 => 'Sangguniang Kabataan Chairman',
                7 => 'Sangguniang Kabawad',
                9 => 'System Admin',
            ];

            $authorName   = $post->author->name ?? 'Unknown User';
            $authorAvatar = $post->author->avatar ?? '/assets/DEFAULT.jpg';
            $authorRole   = $roleMap[$post->author->fk_role_id ?? 1] ?? 'Resident';

            $createdAt = $post->created_at ?? now();
            $title = strlen($post->content) > 50
                ? substr($post->content, 0, 50) . '...'
                : ($post->content ?: 'Untitled Post');

            $images = [];
            if (!empty($post->image_content)) {
                $images[] = asset('storage/' . $post->image_content);
            }

            $formattedSingle = [
                'id' => $post->post_id,
                'author' => $authorName,
                'avatar' => $authorAvatar,
                'role' => $authorRole,
                'tags' => $post->tags->pluck('tag_name')->toArray(),
                'date' => Carbon::parse($createdAt)->toISOString(),
                'time' => Carbon::parse($createdAt)->format('g:i A'),
                'title' => $title,
                'content' => $post->content,
                'images' => $images,
                'video_content' => $post->video_content,
                'likes' => 0,
                'dislikes' => 0,
                'comments' => 0,
                'userLiked' => false,
                'userDisliked' => false,
                'commentsList' => [],
            ];

            // Also fetch the announcements list (so the page has posts + selectedPost)
            $posts = Post::with(['author', 'tags'])
                ->where('section', 'Announcement')
                ->orderBy('created_at', 'desc')
                ->get();

            $formattedPosts = $posts->map(function ($post) use ($roleMap) {
                $authorName = $post->author->name ?? 'Unknown User';
                $authorAvatar = $post->author->avatar ?? '/assets/DEFAULT.jpg';
                $authorRole = $roleMap[$post->author->fk_role_id ?? 1] ?? 'Resident';
                $createdAt = $post->created_at ?? now();
                $title = strlen($post->content) > 50
                    ? substr($post->content, 0, 50) . '...'
                    : ($post->content ?: 'Untitled Post');
                $images = [];
                if (!empty($post->image_content)) {
                    $images[] = asset('storage/' . $post->image_content);
                }
                return [
                    'id' => $post->post_id,
                    'author' => $authorName,
                    'avatar' => $authorAvatar,
                    'role' => $authorRole,
                    'tags' => $post->tags->pluck('tag_name')->toArray(),
                    'date' => Carbon::parse($createdAt)->toISOString(),
                    'time' => Carbon::parse($createdAt)->format('g:i A'),
                    'title' => $title,
                    'content' => $post->content,
                    'images' => $images,
                    'video_content' => $post->video_content,
                    'likes' => 0,
                    'dislikes' => 0,
                    'comments' => 0,
                    'userLiked' => false,
                    'userDisliked' => false,
                    'commentsList' => [],
                ];
            });

            return Inertia::render('User/Employee/E_Announcement', [
                'posts' => $formattedPosts->values()->toArray(),
                'selectedPost' => $formattedSingle,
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
            Log::error('❌ ERROR in announcementShow: ' . $e->getMessage());
            return redirect()->route('announcement_employee')->with('error', 'Error fetching announcement.');
        }
    }

}
