# Select2 Implementation Guide

## Overview
Select2 has been integrated into the project to provide enhanced dropdown search and filtering functionality across all select elements. This guide explains how to use it.

## What is Select2?
Select2 is a jQuery-based selection box replacement providing better search, filtering, and UI for select elements. It works with single and multiple selections.

## Setup (Already Done)
- ✅ Select2 CSS and JS libraries added to `/resources/views/layouts/super-admin.blade.php`
- ✅ Bootstrap 5 theme applied
- ✅ jQuery already available in the project
- ✅ Auto-initialization on page load for all elements with class `select2-init`

## Usage

### Method 1: Using the Blade Component (Recommended)
The easiest way to add Select2 to your forms:

```blade
<x-select2-select
    name="user_id"
    id="user_id"
    label="เลือกผู้ใช้งาน"
    placeholder="-- กรุณาเลือก --"
    :options="[1 => 'User 1', 2 => 'User 2']"
    :selected="old('user_id', $defaultValue)"
    required
    :error="$errors->first('user_id')"
    searchable="true"
/>
```

### Component Props:
| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `name` | string | - | Form input name attribute |
| `id` | string | - | HTML id attribute (defaults to name) |
| `label` | string | - | Input label text |
| `placeholder` | string | 'กรุณาเลือก' | Placeholder text |
| `options` | array | [] | Options as key => label pairs |
| `selected` | mixed | null | Currently selected value(s) |
| `required` | boolean | false | Whether field is required |
| `disabled` | boolean | false | Disable the select |
| `multiple` | boolean | false | Allow multiple selections |
| `help` | string | null | Helper text below input |
| `error` | string | null | Error message text |
| `searchable` | boolean | true | Enable search/filter |

### Method 2: Manual HTML Select
If you prefer to convert existing selects manually, just add the `select2-init` class:

**Before:**
```blade
<select class="form-select" name="user_id" id="user_id">
    <option value="">-- เลือก --</option>
    @foreach($users as $user)
        <option value="{{ $user->id }}">{{ $user->name }}</option>
    @endforeach
</select>
```

**After:**
```blade
<select class="form-select select2-init" name="user_id" id="user_id">
    <option value="">-- เลือก --</option>
    @foreach($users as $user)
        <option value="{{ $user->id }}">{{ $user->name }}</option>
    @endforeach
</select>
```

## Features
- 🔍 **Search/Filter** - Type to filter options
- ✅ **Multiple Selection** - Allow selecting multiple items
- ✨ **Styling** - Bootstrap 5 theme with custom tweaks
- 🌍 **Thai Language** - Localized placeholder text
- 🎨 **Clear Button** - Option to clear selection
- ♿ **Accessible** - Full ARIA support

## Examples

### Single Selection with Search
```blade
<x-select2-select
    name="shop_id"
    label="เลือกร้านค้า"
    :options="$shops->pluck('name', 'id')->toArray()"
    :selected="old('shop_id')"
/>
```

### Multiple Selection
```blade
<x-select2-select
    name="user_ids[]"
    label="เลือกผู้ใช้งาน"
    multiple
    :options="$users->pluck('name', 'id')->toArray()"
    :selected="old('user_ids', [])"
/>
```

### With Error Handling
```blade
<x-select2-select
    name="category_id"
    label="หมวดหมู่"
    :options="$categories->pluck('name', 'id')->toArray()"
    :selected="old('category_id')"
    :error="$errors->first('category_id')"
    required
/>
```

### With Help Text
```blade
<x-select2-select
    name="payment_method"
    label="วิธีการชำระเงิน"
    :options="['bank' => 'ธนาคาร', 'cash' => 'สด']"
    help="เลือกวิธีการชำระเงินที่ต้องการ"
/>
```

## Styling
The component comes with Bootstrap 5 styling. Custom styles are defined in the component's `<style>` section:
- Consistent borders and focus states
- Blue highlight for selected items
- Proper spacing and sizing

## Programmatic Usage
If you need to initialize Select2 on dynamically added elements:

```javascript
// Initialize specific element
$('#my-select').select2({
    theme: 'bootstrap-5',
    allowClear: true,
    placeholder: 'กรุณาเลือก',
    language: 'th',
    width: '100%'
});

// Get selected value
const value = $('#my-select').val();

// Set value programmatically
$('#my-select').val(5).trigger('change');

// Open dropdown
$('#my-select').select2('open');

// Destroy Select2
$('#my-select').select2('destroy');
```

## Migration Guide
To convert existing select elements in your forms:

1. **Replace static selects** with the component
2. **Keep the same name and id attributes** for form submissions
3. **Transform collections to arrays** using `.pluck()` or `.mapWithKeys()`
4. **Test form submission** to ensure POST data is correct

### Example Migration
**Before (keptkayas/staffs/create.blade.php):**
```blade
<select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id" required>
    <option value="">-- เลือกผู้ใช้งาน --</option>
    @foreach($usersToAssign as $user)
        <option value="{{ $user->id }}">{{ $user->name }}</option>
    @endforeach
</select>
@error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
```

**After:**
```blade
<x-select2-select
    name="user_id"
    id="user_id"
    label="เลือกผู้ใช้งาน (User)"
    :options="$usersToAssign->mapWithKeys(fn($user) => [$user->id => $user->name])->toArray()"
    :selected="old('user_id')"
    required
    :error="$errors->first('user_id')"
/>
```

## Project-Wide Application
To apply Select2 across the entire project:

1. **Review all create/edit forms** - Look for select elements
2. **Replace with component** - Use `<x-select2-select>` instead
3. **Test thoroughly** - Ensure form submissions work correctly
4. **Update table filters** - Apply to index page filters as well

## CDN Libraries Used
- **Select2**: https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0
- **Select2 Bootstrap Theme**: https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0

## Browser Support
Select2 works in all modern browsers (Chrome, Firefox, Safari, Edge). IE 11 is not supported.

## Troubleshooting

### Select2 not appearing
- Check browser console for JS errors
- Ensure jQuery is loaded before Select2 scripts
- Verify the `select2-init` class is present on the select element

### Options not showing
- Make sure options array has the correct format: `['value' => 'label']`
- Use `.toArray()` on Laravel collections
- Check that selected value matches an option's value

### Form submission issues
- Verify the `name` attribute matches your form field name
- For multiple selects, ensure the name ends with `[]`
- Check the form action route is correct

## Support
For issues or questions, refer to:
- Select2 Documentation: https://select2.org/
- Component file: `/resources/views/components/select2-select.blade.php`
- Layout file: `/resources/views/layouts/super-admin.blade.php`
