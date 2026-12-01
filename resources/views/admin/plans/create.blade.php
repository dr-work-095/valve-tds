<div>
    <!-- Let all your things have their places; let each part of your business have its time. - Benjamin Franklin -->
</div>
<x-layouts.dashboard :page-title="'Create plan'" :admin-mode="true" :tenant="null" :user="auth('admin')->user()">
    @include('admin.plans.form', [
        'plan' => null,
        'formAction' => route('admin.plans.store'),
        'formMethod' => 'POST',
        'submitLabel' => 'Create plan',
    ])
</x-layouts.dashboard>
