<x-layouts.admin title="Analytics">
    <div class="space-y-8">
        <!-- Overview Summary Row -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <x-stat-card 
                title="30-Day Total Messages" 
                :value="number_format(array_sum($messagesData))" 
                subtitle="Last 30 days total"
            >
                <x-slot:icon><x-icons.conversations /></x-slot:icon>
            </x-stat-card>

            <x-stat-card 
                title="30-Day Tokens Used" 
                :value="number_format(array_sum($tokensData))" 
                subtitle="Total LLM tokens consumed"
            >
                <x-slot:icon><x-icons.analytics /></x-slot:icon>
            </x-stat-card>

            <x-stat-card 
                title="Unique Sessions" 
                :value="number_format($totalSessions)" 
                subtitle="Unique visitor chat sessions"
            >
                <x-slot:icon><x-icons.dashboard /></x-slot:icon>
            </x-stat-card>
        </div>

        <!-- Charts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Line Chart: Messages Today -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 mb-4">Daily Messages (Last 30 Days)</h3>
                <div class="relative h-72">
                    <canvas id="messagesChart"></canvas>
                </div>
            </div>

            <!-- Bar Chart: Tokens Used -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm">
                <h3 class="text-base font-bold text-gray-900 mb-4">Tokens Used (Last 30 Days)</h3>
                <div class="relative h-72">
                    <canvas id="tokensChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js CDN script loaded only on analytics page per spec -->
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const dates = @json($dates);
                const messages = @json($messagesData);
                const tokens = @json($tokensData);

                // Messages Line Chart
                const ctxMessages = document.getElementById('messagesChart').getContext('2d');
                new Chart(ctxMessages, {
                    type: 'line',
                    data: {
                        labels: dates,
                        datasets: [{
                            label: 'Messages',
                            data: messages,
                            borderColor: '#002147',
                            backgroundColor: 'rgba(0, 33, 71, 0.08)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2,
                            pointRadius: 3,
                            pointBackgroundColor: '#F6931D'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                            x: { grid: { display: false } }
                        }
                    }
                });

                // Tokens Bar Chart
                const ctxTokens = document.getElementById('tokensChart').getContext('2d');
                new Chart(ctxTokens, {
                    type: 'bar',
                    data: {
                        labels: dates,
                        datasets: [{
                            label: 'Tokens',
                            data: tokens,
                            backgroundColor: '#F6931D',
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                            x: { grid: { display: false } }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-layouts.admin>
