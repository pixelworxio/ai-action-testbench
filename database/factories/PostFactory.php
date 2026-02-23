<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\Post>
 */
class PostFactory extends Factory
{
    /**
     * Tech / SaaS topics for realistic blog content.
     *
     * @var array<string>
     */
    private static array $topics = [
        'Laravel Service Container',
        'REST APIs with Sanctum',
        'Eloquent Relationships',
        'Queue Workers in Laravel',
        'Test-Driven Development with Pest',
        'Livewire Components',
        'Filament Admin Panels',
        'Redis Caching Strategies',
        'Event Sourcing Patterns',
        'Zero-Downtime Deployments',
        'Laravel Horizon',
        'Rate Limiting Middleware',
        'Multi-Tenancy in Laravel',
        'Database Indexing for Performance',
        'Laravel Octane and Swoole',
        'Tailwind CSS v4 Migration',
        'API Versioning Best Practices',
        'Laravel Pulse Monitoring',
        'Telescope and Debugbar',
        'Soft Deletes and Pruning',
    ];

    /** @var array<string> */
    private static array $authors = [
        'Alex Chen',
        'Maria Santos',
        'James Wright',
        'Sarah Kim',
        'Carlos Ruiz',
        'Emma Thompson',
        'David Park',
        'Priya Nair',
        'Tom Becker',
        'Lena Fischer',
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $topic = fake()->unique()->randomElement(self::$topics);

        return [
            'title' => $this->titleFor($topic),
            'author' => fake()->randomElement(self::$authors),
            'status' => fake()->randomElement(['published', 'published', 'published', 'published', 'published', 'published', 'published', 'draft', 'draft', 'draft']),
            'body' => $this->bodyFor($topic),
            'ai_summary' => null,
        ];
    }

    /** Factory state: mark as published. */
    public function published(): static
    {
        return $this->state(['status' => 'published']);
    }

    /** Factory state: mark as draft. */
    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    /** Factory state: include a pre-generated AI summary. */
    public function withSummary(): static
    {
        return $this->state(function (array $attributes) {
            return ['ai_summary' => fake()->sentences(3, true)];
        });
    }

    // ---------------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------------

    private function titleFor(string $topic): string
    {
        $prefixes = [
            'A Deep Dive into',
            'Mastering',
            'Understanding',
            'Building with',
            'Getting Started with',
            'Advanced',
            'Practical',
            'The Developer\'s Guide to',
        ];

        return fake()->randomElement($prefixes).' '.$topic;
    }

    private function bodyFor(string $topic): string
    {
        // Three realistic-length paragraphs, referencing the topic by name.
        $paragraphs = [
            fake()->realText(350).' In the context of '.$topic.', '.fake()->realText(200),
            fake()->realText(400),
            fake()->realText(300).' Mastering '.$topic.' will '.fake()->realText(150),
        ];

        return implode("\n\n", $paragraphs);
    }
}
