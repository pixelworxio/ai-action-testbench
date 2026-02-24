<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<\App\Models\BusinessApplication>
 */
final class BusinessApplicationFactory extends Factory
{
    /** @var string[] */
    private static array $industries = [
        'Technology', 'Healthcare', 'Retail', 'Financial Services', 'Consulting',
        'Manufacturing', 'Hospitality', 'Real Estate', 'Education', 'Logistics',
        'Marketing', 'Legal Services', 'Construction', 'Media', 'Food & Beverage',
    ];

    /** @var string[] */
    private static array $platforms = [
        'Stripe', 'Square', 'PayPal', 'QuickBooks', 'Shopify', 'WooCommerce', 'NetSuite',
    ];

    /** @var string[] */
    private static array $heardVia = [
        'Google Search', 'Social Media', 'Referral', 'Conference', 'Partner', 'Email Campaign', 'LinkedIn',
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $companyName = fake()->company();
        $state = fake()->stateAbbr();

        return [
            'company_name' => $companyName,
            'dba' => fake()->boolean(30) ? fake()->company() : null,
            'industry' => fake()->randomElement(self::$industries),
            'website' => fake()->boolean(70) ? 'https://www.'.fake()->domainName() : null,
            'phone' => fake()->phoneNumber(),
            'address_line_1' => fake()->streetAddress(),
            'address_line_2' => fake()->boolean(20) ? 'Suite '.fake()->numberBetween(100, 999) : null,
            'city' => fake()->city(),
            'state' => $state,
            'postal_code' => fake()->postcode(),
            'country' => 'US',
            'business_license_number' => fake()->boolean(70) ? strtoupper($state).'-'.fake()->numerify('########') : null,
            'insurance_provider' => fake()->boolean(60) ? fake()->randomElement(['State Farm', 'Allstate', 'Liberty Mutual', 'Travelers', 'Chubb', 'Hartford', 'Nationwide']) : null,
            'contact_name' => fake()->name(),
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'contact_dob' => fake()->dateTimeBetween('-65 years', '-25 years')->format('Y-m-d'),
            'heard_via' => fake()->boolean(80) ? fake()->randomElement(self::$heardVia) : null,
            'referred_by' => fake()->boolean(20) ? fake()->name() : null,
            'previous_platform' => fake()->boolean(50) ? fake()->randomElement(self::$platforms) : null,
        ];
    }
}
