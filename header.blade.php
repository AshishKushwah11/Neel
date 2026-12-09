@php
use Illuminate\Support\Facades\DB;

$allCategories = get_property_categories([
'indent' => '↳',
'conditions' => [
'status' => \Botble\Base\Enums\BaseStatusEnum::PUBLISHED,
]
]);

$categoriesSale = [];
$categoriesRent = [];
$subCategoriesGrouped = [];

// Group subcategories
foreach ($allCategories as $category) {
if (!empty($category->parent_id) && $category->parent_id > 0) {
$subCategoriesGrouped[$category->parent_id][] = $category;
}
}

// Filter parent categories
foreach ($allCategories as $category) {
if (empty($category->parent_id) || $category->parent_id <= 0) { $type=$category->type ?? 'common';
    if ($type === 'sale') {
    $categoriesSale[] = $category;
    } elseif ($type === 'rent') {
    $categoriesRent[] = $category;
    } elseif ($type === 'common') {
    $categoriesSale[] = $category;
    $categoriesRent[] = $category;
    }
    }
    }

    $localities = DB::table('re_properties')
    ->select('locality')
    ->whereNotNull('locality')
    ->where('locality', '!=', '')
    ->distinct()
    ->orderBy('locality', 'asc')
    ->pluck('locality');

    $locations = DB::table('re_properties')
    ->select('location')
    ->whereNotNull('location')
    ->where('location', '!=', '')
    ->distinct()
    ->orderBy('location', 'asc')
    ->pluck('location');

    
    $backgroundImage = $shortcode->background_image ?: theme_option('home_banner');
    @endphp

    <div class="home_banner"
        style="background-image: url({{ $backgroundImage ? RvMedia::getImageUrl($backgroundImage) : Theme::asset()->url('images/banner.jpg') }}); background-size: cover; background-position: center; padding: 40px 20px;">

        <div class="topsearch text-center">
            @if (theme_option('home_banner_description'))
            <h1 class="text-white mb-4 banner-text-description">
                {{ $shortcode->title ?: theme_option('home_banner_description') }}
            </h1>
            @endif

            <!-- Multi-step Form -->
            <div id="multiStepForm"
                style="max-width:600px;margin:0 auto;background:#fff;padding:25px;border-radius:10px;">

                <!-- Step 1 -->
                <div class="step" id="step1">
                    <h4>Select Type</h4>
                    <div style="display:flex;gap:20px;justify-content:center;">
                        <button type="button" class="step-btn" onclick="nextStep('sale')"
                            style="padding:12px 30px;background:#007bff;color:#fff;border:none;border-radius:6px;">
                            Sale
                        </button>
                        <button type="button" class="step-btn" onclick="nextStep('rent')"
                            style="padding:12px 30px;background:#28a745;color:#fff;border:none;border-radius:6px;">
                            Rent
                        </button>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="step" id="step2" style="display:none;">
                    <h4>Select Category</h4>
                    <div id="categoryList" style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;"></div>
                    <div style="margin-top:20px;text-align:center;">
                        <button type="button" onclick="goBack('step1')"
                            style="padding:8px 20px;border:none;background:#6c757d;color:#fff;border-radius:6px;">
                            ⬅ Back
                        </button>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="step" id="step3" style="display:none;">
                    <h4>Select Subcategory</h4>
                    <div id="subcategoryList" style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;">
                    </div>
                    <div style="margin-top:20px;text-align:center;">
                        <button type="button" onclick="goBack('step2')"
                            style="padding:8px 20px;border:none;background:#6c757d;color:#fff;border-radius:6px;">
                            ⬅ Back
                        </button>
                        <button type="button" onclick="nextToLocation()"
                            style="padding:10px 25px;border:none;background:#007bff;color:#fff;border-radius:6px;">
                            Skip →
                        </button>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="step" id="step4" style="display:none;">
                    <h4>Enter Location</h4>

                    <!-- Manual input field -->
                    <input type="text" id="location" placeholder="Enter location" class="form-control"
                        style="margin-bottom: 15px;" />

                    <!-- Show all localities as clickable buttons -->
                    <div id="localityButtons"
                        style="display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-bottom: 20px;">
                        @foreach($localities as $loc)
                        <button type="button" onclick="selectLocation('{{ $loc }}')"
                            style="padding: 8px 15px; background: #007bff; color: #fff; border: none; border-radius: 20px; font-size: 14px;">
                            {{ $loc }}
                        </button>
                        @endforeach
                    </div>

                    <!-- Navigation Buttons -->
                    <div style="text-align:center;">
                        <button type="button" onclick="goBackFromStep4()"
                            style="padding:8px 20px;border:none;background:#6c757d;color:#fff;border-radius:6px;">
                            ⬅ Back
                        </button>&nbsp;&nbsp;
                        <button id="searchBtn" type="button"
                            style="padding:12px 30px;background:#007bff;color:#fff;border:none;border-radius:6px;"
                            onclick="submitSearch()">
                            Search
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>



    <script>
    const categoriesSale = @json($categoriesSale);
    const categoriesRent = @json($categoriesRent);
    const subCategoriesGrouped = @json($subCategoriesGrouped);

    let selectedType = null;
    let selectedCategory = null;

    function showStep(stepId) {
        document.querySelectorAll('.step').forEach(s => s.style.display = 'none');
        document.getElementById(stepId).style.display = 'block';
    }

    function goBack(stepId) {
        showStep(stepId);
    }

    function nextStep(type) {
        selectedType = type;
        const list = document.getElementById('categoryList');



        list.innerHTML = '';
        console.log("Selected Type", selectedType);

        const categories = type === 'sale' ? categoriesSale : categoriesRent;

        if (categories.length === 0) {
            list.innerHTML = '<p>No categories available</p>';
        } else {
            categories.forEach(cat => {
                const btn = document.createElement('button');
                btn.className = 'cat-btn';
                btn.style = "padding:10px 20px;border:none;border-radius:6px;background:#007bff;color:#fff;";
                btn.innerText = cat.name;
                btn.onclick = () => selectCategory(cat);
                list.appendChild(btn);
            });
        }
        showStep('step2');
    }

    function selectCategory(cat) {
        selectedCategory = cat.name;

        const subcats = subCategoriesGrouped[cat.id] || [];
        const list = document.getElementById('subcategoryList');
        list.innerHTML = '';
        console.log("Selected Parent Category ID:", cat.name);

        if (subcats.length === 0) {
            nextToLocation();
        } else {
            subcats.forEach(sub => {
                const btn = document.createElement('button');
                btn.className = 'subcat-btn';
                btn.style = "padding:8px 18px;border:none;border-radius:6px;background:#6c757d;color:#fff;";
                btn.innerText = sub.name;
                btn.onclick = () => {
                    console.log("Selected Subcategory:", sub.id);
                    nextToLocation();
                };
                list.appendChild(btn);
            });
            showStep('step3');
        }
    }

    function nextToLocation() {
        showStep('step4');
    }

    function goBackFromStep4() {
        try {
            if (selectedCategory != null) {
                const subs = subCategoriesGrouped[selectedCategory] || [];
                if (!subs || subs.length === 0) {
                    showStep('step2');
                    return;
                }
            }
        } catch (err) {
            console.warn('Error checking subcategories in goBackFromStep4', err);
        }
        showStep('step3');
    }

    function selectLocation(loc) {
        document.getElementById('location').value = loc;
    }

    function submitSearch() {
        const location = document.getElementById('location').value.trim();

        if (!selectedType) {
            alert("Please select Sale or Rent.");
            return;
        }

        if (!selectedCategory) {
            alert("Please select a Category.");
            return;
        }

        const queryParams = new URLSearchParams({
            type: selectedType,
            k: selectedCategory,
            location: location
        });

        const url = {{ route('public.properties') }}?${queryParams.toString()};
        window.location.href = url;
    }
    </script>