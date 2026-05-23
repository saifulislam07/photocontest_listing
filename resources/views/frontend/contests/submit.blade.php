@extends('layouts.frontend')

@section('title', 'Submit a photography contest | '.config('app.name'))

@section('content')
    <section class="page-hero">
        <div class="container page-heading">
            <p class="eyebrow">For contest organizers</p>
            <h1>Submit a photography contest for review.</h1>
            <p class="page-intro">Send structured contest details to our editorial team. Approved contests appear in the public directory after moderation.</p>
        </div>
    </section>

    <section class="section section-white">
        <div class="container submit-layout">
            <form class="contact-form submit-contest-form" method="post" enctype="multipart/form-data" action="{{ route('contests.submit.store') }}">
                @csrf

                <div class="form-section">
                    <p class="eyebrow">Contest identity</p>
                    <div class="form-grid">
                        <div>
                            <label for="title">Title *</label>
                            <input id="title" name="title" value="{{ old('title') }}" required>
                            @error('title') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="organizer">Organizer *</label>
                            <input id="organizer" name="organizer" value="{{ old('organizer') }}" required>
                            @error('organizer') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email">Organizer email *</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
                            @error('email') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="website">Website *</label>
                            <input id="website" type="url" name="website" value="{{ old('website') }}" placeholder="https://example.com/contest" required>
                            @error('website') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <p class="eyebrow">Listing details</p>
                    <div class="form-grid">
                        <div>
                            <label for="category_id">Theme</label>
                            <select id="category_id" name="category_id">
                                <option value="">Select theme</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="country_id">Country</label>
                            <select id="country_id" name="country_id">
                                <option value="">Global / online</option>
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}" @selected(old('country_id') == $country->id)>{{ $country->name }}</option>
                                @endforeach
                            </select>
                            @error('country_id') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="deadline">Deadline *</label>
                            <input id="deadline" type="date" name="deadline" value="{{ old('deadline') }}" required>
                            @error('deadline') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="logo">Contest logo</label>
                            <input id="logo" type="file" name="logo" accept="image/*">
                            @error('logo') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <p class="eyebrow">Promotional copy</p>
                    <div class="form-grid">
                        <div>
                            <label for="teaser">Teaser</label>
                            <input id="teaser" name="teaser" value="{{ old('teaser') }}" maxlength="70" placeholder="Max 70 characters">
                            @error('teaser') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="short_description">Short description *</label>
                            <input id="short_description" name="short_description" value="{{ old('short_description') }}" maxlength="240" required>
                            @error('short_description') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label for="description">Full description *</label>
                        <textarea id="description" name="description" rows="7" required>{{ old('description') }}</textarea>
                        @error('description') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="form-section">
                    <p class="eyebrow">Fees, prizes, and rules</p>
                    <div class="form-grid">
                        <div>
                            <label for="fee_type">Is contest paid or free? *</label>
                            <select id="fee_type" name="fee_type" required>
                                <option value="free" @selected(old('fee_type', 'free') === 'free')>Free</option>
                                <option value="paid" @selected(old('fee_type') === 'paid')>Paid</option>
                            </select>
                            @error('fee_type') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="entry_fee">Entry fee</label>
                            <input id="entry_fee" type="number" step="0.01" min="0" name="entry_fee" value="{{ old('entry_fee') }}">
                            @error('entry_fee') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="currency">Currency</label>
                            <input id="currency" name="currency" value="{{ old('currency', 'USD') }}" maxlength="3">
                            @error('currency') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="prize">Prizes *</label>
                            <input id="prize" name="prize" value="{{ old('prize') }}" required>
                            @error('prize') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="form-grid">
                        <div>
                            <label for="eligibility">Eligibility *</label>
                            <textarea id="eligibility" name="eligibility" rows="5" required>{{ old('eligibility') }}</textarea>
                            @error('eligibility') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="copyrights">Copyrights & usage rights *</label>
                            <textarea id="copyrights" name="copyrights" rows="5" required>{{ old('copyrights') }}</textarea>
                            @error('copyrights') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <p class="eyebrow">Backlink</p>
                    <label for="backlink_url">Backlink URL</label>
                    <input id="backlink_url" type="url" name="backlink_url" value="{{ old('backlink_url') }}" placeholder="https://example.com/partners">
                    @error('backlink_url') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <button class="button" type="submit">Submit for review</button>
            </form>

            <aside class="submit-sidebar">
                <div class="sidebar-block">
                    <p class="eyebrow">Review process</p>
                    <div class="submit-steps">
                        <span>1. Organizer submits structured details.</span>
                        <span>2. Editors verify rules, deadline, and website.</span>
                        <span>3. Approved contests are published in the directory.</span>
                    </div>
                </div>
                <div class="sidebar-block">
                    <p class="eyebrow">Useful fields</p>
                    <p class="section-copy">Clear eligibility, copyright terms, prizes, and a working official link help editors approve listings faster.</p>
                </div>
            </aside>
        </div>
    </section>
@endsection
