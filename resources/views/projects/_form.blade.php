<label for="name">Name</label>
<input type="text" id="name" name="name" value="{{ old('name', $project->name) }}" class="{{ $errors->has('name') ? 'invalid' : '' }}">
@error('name') <div class="error">{{ $message }}</div> @enderror

<label for="description">Description (optional)</label>
<textarea id="description" name="description" rows="4">{{ old('description', $project->description) }}</textarea>
@error('description') <div class="error">{{ $message }}</div> @enderror

<label for="deadline">Deadline (optional)</label>
<input type="date" id="deadline" name="deadline" value="{{ old('deadline', $project->deadline?->format('Y-m-d')) }}" class="{{ $errors->has('deadline') ? 'invalid' : '' }}">
@error('deadline') <div class="error">{{ $message }}</div> @enderror