<div>
    <!-- The only way to do great work is to love what you do. - Steve Jobs -->
</div>
<x-layouts.dashboard :page-title="'Edit plan'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    @include('admin.plans.form', [
        'plan' => $plan,
        'formAction' => route('admin.plans.update', $plan),
        'formMethod' => 'PUT',
        'submitLabel' => 'Save plan',
    ])
</x-layouts.dashboard>
