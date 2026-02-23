<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $posts = [
            [
                'title' => 'Understanding Laravel Service Containers',
                'author' => 'Alex Chen',
                'status' => 'published',
                'body' => "Laravel's service container is a powerful tool for managing class dependencies and performing dependency injection. At its core, the container is a tool for binding classes and resolving them later. It's one of the most important features in the entire framework.\n\nUnderstanding the service container allows you to build large, powerful applications while keeping coupling low. It makes your application more testable by allowing you to swap implementations easily. The container auto-resolves dependencies using PHP's reflection API.\n\nIn practice, you'll interact with the container through service providers, which are the central place to configure your application. Every time a binding is resolved, the container injects its dependencies automatically.",
                'ai_summary' => 'Laravel\'s service container manages class dependencies and enables powerful dependency injection throughout the framework. It uses PHP reflection to auto-resolve dependencies and is configured through service providers. Understanding it is key to building testable, loosely coupled Laravel applications.',
            ],
            [
                'title' => 'Building REST APIs with Laravel Sanctum',
                'author' => 'Maria Santos',
                'status' => 'published',
                'body' => "Laravel Sanctum provides a featherweight authentication system for SPAs, mobile applications, and simple token-based APIs. Unlike Passport, Sanctum does not use OAuth, making it simpler to implement for most use cases.\n\nSanctum issues API tokens that are stored in the database. When a token is used, Sanctum validates it against the database and identifies the associated user. Tokens can be assigned abilities to restrict what actions they may perform.\n\nFor SPA authentication, Sanctum uses Laravel's cookie-based session authentication, giving you all the protections of session authentication while still responding to JSON requests in an API-friendly way.",
                'ai_summary' => 'Laravel Sanctum offers lightweight token-based authentication for APIs and SPAs without the complexity of OAuth. It stores tokens in the database with optional ability scoping, and supports cookie-based session auth for SPAs. It\'s the go-to choice for most token authentication use cases in Laravel.',
            ],
            [
                'title' => 'Mastering Eloquent Relationships',
                'author' => 'James Wright',
                'status' => 'published',
                'body' => "Eloquent makes working with database relationships elegant and expressive. Whether you need hasOne, hasMany, belongsTo, or many-to-many relationships, Eloquent provides a clean API for defining and querying them.\n\nEager loading is critical for avoiding the N+1 query problem. By using the `with()` method, you can load related models in a single query rather than one per parent record. This can dramatically improve performance in list views.\n\nPolymorphic relationships allow a model to belong to more than one other model using a single association. This is useful for features like comments or tags that can be attached to multiple different model types.",
                'ai_summary' => null,
            ],
            [
                'title' => 'Queue Workers and Job Processing in Laravel',
                'author' => 'Sarah Kim',
                'status' => 'published',
                'body' => "Queues allow you to defer time-consuming tasks, such as sending emails or processing uploads, dramatically speeding up your application's web requests. Laravel supports multiple queue backends including Redis, Amazon SQS, and database queues.\n\nJobs are the classes that represent the work to be queued. They should be small, focused, and idempotent. A job should do one thing and do it well. Failed jobs can be retried automatically and logged for later inspection.\n\nHorizon is a dashboard for monitoring queue health, throughput, and failed jobs. It provides beautiful metrics and lets you configure how many workers are running per queue. Proper queue management is essential for production Laravel applications.",
                'ai_summary' => 'Laravel queues defer time-consuming tasks to background workers, supporting multiple backends like Redis and SQS. Jobs should be small and idempotent, with automatic retry on failure. Laravel Horizon provides a monitoring dashboard for production queue health and metrics.',
            ],
            [
                'title' => 'Test-Driven Development with Pest PHP',
                'author' => 'Carlos Ruiz',
                'status' => 'draft',
                'body' => "Pest is a testing framework built on top of PHPUnit that provides a beautiful and expressive API for writing tests. It encourages test-driven development by making tests easy and enjoyable to write.\n\nWith Pest, you define tests using the `it()` and `test()` functions and assertions using `expect()`. The fluent assertion API reads like natural language, making tests self-documenting. Datasets allow you to run the same test with multiple inputs.\n\nArchitecture tests let you enforce design decisions at the test level. You can assert that controllers don't use static methods, or that all models extend the base Eloquent class. This keeps your codebase clean and consistent.",
                'ai_summary' => null,
            ],
            [
                'title' => 'Introduction to Livewire v4 Components',
                'author' => 'Alex Chen',
                'status' => 'published',
                'body' => "Livewire is a full-stack framework for Laravel that makes building dynamic interfaces simple without leaving PHP. With Livewire v4, components are faster and the API is more intuitive than ever.\n\nEach Livewire component is a PHP class with public properties that are automatically synchronized with the browser. When a property changes on the server, the DOM is updated reactively. This makes it trivial to build real-time search, form validation, and complex UIs.\n\nLivewire v4 introduces method injection, allowing you to type-hint dependencies directly in action methods rather than the constructor. This makes testing easier and reduces class coupling. Combined with Alpine.js, you can handle any client-side interaction that Livewire doesn't cover.",
                'ai_summary' => 'Livewire v4 enables dynamic PHP-driven UIs with automatic property syncing between server and browser. Method injection simplifies dependency management in action methods, and Alpine.js handles client-side interactions. It\'s the modern way to build reactive Laravel UIs without JavaScript frameworks.',
            ],
            [
                'title' => 'Filament v5: Building Admin Panels Fast',
                'author' => 'Emma Thompson',
                'status' => 'draft',
                'body' => "Filament is a collection of beautiful full-stack components for Laravel developers. With Filament v5, you can build complete admin panels with CRUD resources, custom pages, and complex forms in a fraction of the time.\n\nResources are the heart of Filament. A single resource generates list, create, edit, and view pages for any Eloquent model. The table builder lets you add sortable, searchable columns, filters, and bulk actions with minimal code.\n\nFilament's schema system unifies forms and infolists into a single, composable API. Actions can be attached to table rows, page headers, and form fields. The ecosystem includes plugins for charts, calendars, media libraries, and much more.",
                'ai_summary' => null,
            ],
            [
                'title' => 'Caching Strategies for High-Traffic Laravel Apps',
                'author' => 'Maria Santos',
                'status' => 'published',
                'body' => "Effective caching is one of the most impactful optimizations you can make to a Laravel application. Laravel provides a unified cache API that works with Redis, Memcached, and file-based caching.\n\nThe `remember()` method is the workhorse of Laravel caching. It checks the cache for a value, and if not found, executes a callback to compute it and stores the result. Cache tags let you group related cached items and clear them as a unit.\n\nFor database queries, the `cache()` method on query builders lets you cache query results directly. Route caching and config caching should be part of every production deployment. HTTP response caching with appropriate headers can reduce server load even further.",
                'ai_summary' => 'Laravel\'s unified cache API supports Redis, Memcached, and file backends with the convenient `remember()` pattern for compute-on-miss caching. Cache tags enable grouped invalidation, while query, route, and config caching are essential production optimizations. Proper caching strategy dramatically improves high-traffic app performance.',
            ],
            [
                'title' => 'Event Sourcing Patterns in Laravel',
                'author' => 'James Wright',
                'status' => 'draft',
                'body' => "Event sourcing is an architectural pattern where changes to application state are stored as a sequence of events. Instead of updating records in place, you append events to an event store and derive current state by replaying them.\n\nIn Laravel, you can implement event sourcing using packages like Spatie's laravel-event-sourcing. Aggregates are domain objects that process commands and emit events. Projectors listen to events and build read models optimized for specific queries.\n\nEvent sourcing provides a complete audit log by default, easy rollback to any past state, and the ability to build new projections from historical events. The tradeoff is added complexity—it's most valuable for domains where auditability and temporal queries matter.",
                'ai_summary' => null,
            ],
            [
                'title' => 'Deploying Laravel with Laravel Forge and Envoyer',
                'author' => 'Carlos Ruiz',
                'status' => 'published',
                'body' => "Laravel Forge is a server provisioning and deployment tool that takes the pain out of DevOps. It configures Nginx, PHP, MySQL, Redis, and SSL certificates with a few clicks, letting you focus on your application.\n\nEnvoyer handles zero-downtime deployments by maintaining multiple release directories on the server. It switches the current symlink only after a new release has been fully prepared and health-checked, ensuring users never see a broken deployment.\n\nCombined, Forge and Envoyer provide a professional deployment pipeline suitable for serious production workloads. Deployment hooks let you run migrations, clear caches, and restart queue workers automatically as part of every release.",
                'ai_summary' => 'Laravel Forge automates server provisioning for Nginx, PHP, MySQL, and Redis, while Envoyer handles zero-downtime deployments via atomic symlink switching. Together they form a production-grade deployment pipeline with automated hooks for migrations and cache clearing.',
            ],
        ];

        foreach ($posts as $post) {
            Post::create($post);
        }
    }
}
