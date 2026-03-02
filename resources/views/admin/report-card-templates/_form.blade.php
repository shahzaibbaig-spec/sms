@php
    $layoutData = is_array($template->layout_json ?? null) ? $template->layout_json : [];
    $showAttendance = (bool) old('show_attendance', $template->show_attendance ?? true);
    $showRemarks = (bool) old('show_remarks', $layoutData['show_remarks'] ?? $template->show_teacher_remarks ?? true);
    $showGpa = (bool) old('show_gpa', $layoutData['show_gpa'] ?? false);
    $showPrincipalSignature = (bool) old('show_principal_signature', $template->show_principal_signature ?? true);
    $isActive = (bool) old('is_active', $template->is_active ?? true);
    $layoutJsonValue = old('layout_json', $layoutJsonText ?? '');
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="md:col-span-2">
        <label class="block text-sm text-gray-700 mb-1">Template Name</label>
        <input
            type="text"
            name="name"
            value="{{ old('name', $template->name) }}"
            class="w-full rounded border-gray-300"
            required
        >
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm text-gray-700 mb-1">Description</label>
        <textarea name="description" rows="3" class="w-full rounded border-gray-300" placeholder="Optional description">{{ old('description', $template->description) }}</textarea>
    </div>

    <div>
        <label class="block text-sm text-gray-700 mb-1">Grading Scale Type</label>
        <select name="grading_scale_type" class="w-full rounded border-gray-300" required>
            @foreach (['percentage', 'grade', 'gpa', 'custom'] as $scaleType)
                <option value="{{ $scaleType }}" @selected(old('grading_scale_type', $template->grading_scale_type) === $scaleType)>
                    {{ strtoupper($scaleType) }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="flex items-end">
        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked($isActive)>
            Active Template
        </label>
    </div>

    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 border border-gray-200 rounded p-4 bg-gray-50">
        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="show_attendance" value="1" class="rounded border-gray-300" @checked($showAttendance)>
            Show Attendance %
        </label>

        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="show_remarks" value="1" class="rounded border-gray-300" @checked($showRemarks)>
            Show Remarks
        </label>

        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="show_gpa" value="1" class="rounded border-gray-300" @checked($showGpa)>
            Show GPA
        </label>

        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="show_principal_signature" value="1" class="rounded border-gray-300" @checked($showPrincipalSignature)>
            Show Principal Signature
        </label>
    </div>

    <div>
        <label class="block text-sm text-gray-700 mb-1">School Name (PDF)</label>
        <input
            type="text"
            name="school_name"
            value="{{ old('school_name', $layoutData['school_name'] ?? '') }}"
            class="w-full rounded border-gray-300"
            placeholder="Optional override"
        >
    </div>

    <div>
        <label class="block text-sm text-gray-700 mb-1">School Address (PDF)</label>
        <input
            type="text"
            name="school_address"
            value="{{ old('school_address', $layoutData['school_address'] ?? '') }}"
            class="w-full rounded border-gray-300"
            placeholder="Optional override"
        >
    </div>

    <div>
        <label class="block text-sm text-gray-700 mb-1">Accent Color</label>
        <input
            type="text"
            name="accent_color"
            value="{{ old('accent_color', $layoutData['accent_color'] ?? '#1f4e78') }}"
            class="w-full rounded border-gray-300"
            placeholder="#1f4e78"
        >
    </div>

    <div>
        <label class="block text-sm text-gray-700 mb-1">School Logo Path (public/)</label>
        <input
            type="text"
            name="school_logo"
            value="{{ old('school_logo', $layoutData['school_logo'] ?? '') }}"
            class="w-full rounded border-gray-300"
            placeholder="images/school-logo.png"
        >
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm text-gray-700 mb-1">Principal Signature Path (public/)</label>
        <input
            type="text"
            name="principal_signature"
            value="{{ old('principal_signature', $layoutData['principal_signature'] ?? '') }}"
            class="w-full rounded border-gray-300"
            placeholder="signatures/principal-signature.png"
        >
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm text-gray-700 mb-1">Advanced Layout JSON (optional)</label>
        <textarea
            name="layout_json"
            rows="10"
            class="w-full rounded border-gray-300 font-mono text-xs"
            placeholder='{"custom_key":"custom_value"}'
        >{{ $layoutJsonValue }}</textarea>
        <p class="mt-1 text-xs text-gray-500">
            Custom JSON is merged with toggle settings. Toggle values take priority.
        </p>
    </div>
</div>

