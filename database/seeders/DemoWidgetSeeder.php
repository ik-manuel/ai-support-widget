<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\Widget;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoWidgetSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo admin user with a randomly generated password
        $demoPassword = Str::password(24);

        AdminUser::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Demo Admin',
                'password' => bcrypt($demoPassword),
                'role' => 'owner',
            ]
        );

        $this->command->warn('Demo admin created: admin@example.com');
        $this->command->info('  Password: '.$demoPassword);
        $this->command->warn('  Change this password immediately after first login.');

        // Create demo widget
        Widget::updateOrCreate(
            ['name' => 'Demo Widget'],
            [
                'public_key' => Str::random(32),
                'allowed_domains' => ['localhost', '*.localhost', '127.0.0.1'],
                'brand_color' => '#002147',
                'welcome_message' => 'Hi! How can I help you today?',
                'system_prompt' => "You are a helpful customer support assistant. You help visitors with their questions about our products and services.\n\nKey guidelines:\n- Be concise and helpful\n- If you don't know the answer, say so honestly\n- Never make up information about products or pricing\n- Direct complex issues to human support when appropriate",
                'ai_provider' => 'openai',
                'ai_model' => 'gpt-4o-mini',
                'is_active' => true,
                'rate_limit_per_min' => 20,
                'show_pre_chat_form' => false,
                'personality' => 'friendly',
                'position' => 'right',
                'retention_days_identified' => 30,
                'retention_days_anonymous' => 50,
                'context_window_messages' => 10,
                'max_messages_per_conversation' => 50,
            ]
        );
    }
}
