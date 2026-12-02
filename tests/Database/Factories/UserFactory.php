<?php

namespace IvInteractive\Rotation\Tests\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use IvInteractive\Rotation\Tests\Resources\User;

class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = User::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->name,
            'email' => $this->faker->safeEmail,
            'password' => bcrypt('password'),
            'dob' => encrypt($this->faker->date),
        ];
    }
}
