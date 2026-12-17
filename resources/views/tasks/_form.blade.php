<label for="title">Title</label>
<input type="text" id="title" name="title" value="{{ old('title', $task->title) }}" class="{{ $errors->has('title') ? 'invalid' : '' }}">
@error('title') <div class="error">{{ $message }}</div> @enderror

<label for="description">Description (optional)</label>
<textarea id="description" name="description" rows="4">{{ old('description', $task->description) }}</textarea>
@error('description') <div class="error">{{ $message }}</div> @enderror

<label for="status">Status</label>
<select id="status" name="status">
    @foreach (\App\Models\Task::STATUSES as $value)
        <option value="{{ $value }}" @selected(old('status', $task->status ?? 'todo') === $value)>
            {{ ucfirst(str_replace('_', ' ', $value)) }}
        </option>
    @endforeach
</select>
@error('status') <div class="error">{{ $message }}</div> @enderror

<label for="priority">Priority</label>
<select id="priority" name="priority">
    @foreach (\App\Models\Task::PRIORITIES as $value)
        <option value="{{ $value }}" @selected(old('priority', $task->priority ?? 'medium') === $value)>
            {{ ucfirst($value) }}
        </option>
    @endforeach
</select>
@error('priority') <div class="error">{{ $message }}</div> @enderror

<label for="due_date">Due date (optional)</label>
<input type="date" id="due_date" name="due_date" value="{{ old('due_date', $task->due_date?->format('Y-m-d')) }}" class="{{ $errors->has('due_date') ? 'invalid' : '' }}">
@error('due_date') <div class="error">{{ $message }}</div> @enderror

<label for="assigned_to">Assign to</label>
<select id="assigned_to" name="assigned_to">
    <option value="">Unassigned</option>
    @foreach ($users as $user)
        <option value="{{ $user->id }}" @selected((string) old('assigned_to', $task->assigned_to) === (string) $user->id)>
            {{ $user->name }}
        </option>
    @endforeach
</select>
@error('assigned_to') <div class="error">{{ $message }}</div> @enderror

<label>Tags</label>
@php
    $selectedTags = collect(old('tags', $task->exists ? $task->tags->pluck('id')->all() : []))
        ->map(fn ($id) => (int) $id);
@endphp
<div>
    @forelse ($tags as $tag)
        <label class="check">
            <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked($selectedTags->contains($tag->id))>
            {{ $tag->name }}
        </label>
    @empty
        <span class="muted">No tags yet. Create some on the Tags page.</span>
    @endforelse
</div>
@error('tags') <div class="error">{{ $message }}</div> @enderror
@error('tags.*') <div class="error">{{ $message }}</div> @enderror