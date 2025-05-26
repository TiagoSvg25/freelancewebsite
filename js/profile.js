console.log('Status value before submit:');

const editProfileBtn = document.getElementById('editProfileBtn');
const editProfileForm = document.getElementById('editProfileForm');
const cancelEditBtn = document.getElementById('cancelEditBtn');

if (editProfileBtn) {
    editProfileBtn.addEventListener('click', function() {
        editProfileForm.classList.remove('hidden');
    });
}

if (cancelEditBtn) {
    cancelEditBtn.addEventListener('click', function() {
        editProfileForm.classList.add('hidden');
        imagePreview.classList.add('hidden');
        uploadPlaceholder.classList.remove('hidden');
        imagePreview.src = '#';
        profileImageInput.value = ''; // Clear the file input
    });
}


const profileDropdown = document.querySelector('.profile-dropdown');
if (profileDropdown) {
    profileDropdown.addEventListener('click', function(event) {
        this.querySelector('.dropdown-menu').classList.toggle('active');
        event.stopPropagation();
    });
}
document.addEventListener('click', function() {
    const activeDropdown = document.querySelector('.dropdown-menu.active');
    if (activeDropdown) {
        activeDropdown.classList.remove('active');
    }
});

const statusToggleCheckbox = document.getElementById('statusToggleCheckbox');
const toggleStatusValueInput = document.getElementById('toggle_status_value');
const statusToggleForm = document.getElementById('statusToggleForm');
const toggleSubmitBtn = document.getElementById('toggleSubmitBtn');

console.log('Toggle Submit Button:', toggleSubmitBtn);

if (statusToggleCheckbox) {
    statusToggleCheckbox.addEventListener('change', function() {
        toggleStatusValueInput.value = this.checked ? 'seller' : 'client';
        toggleSubmitBtn.click(); 
    });
}


const imageUploadBox = document.getElementById('imageUploadBox');
const profileImageInput = document.getElementById('profile_image_input');
const imagePreview = document.getElementById('imagePreview');
const uploadPlaceholder = document.getElementById('uploadPlaceholder');
const currentProfilePicDisplay = document.getElementById('currentProfilePicDisplay'); // For updating top avatar

if (imageUploadBox) {
    imageUploadBox.addEventListener('click', () => {
        profileImageInput.click();
    });

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        imageUploadBox.addEventListener(eventName, preventDefaults, false);
        document.body.addEventListener(eventName, preventDefaults, false); // Prevent browser opening file
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        imageUploadBox.addEventListener(eventName, () => {
            imageUploadBox.classList.add('drag-over');
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        imageUploadBox.addEventListener(eventName, () => {
            imageUploadBox.classList.remove('drag-over');
        }, false);
    });

    imageUploadBox.addEventListener('drop', handleDrop, false);

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;

        if (files.length) {
            profileImageInput.files = files;
            handleFiles(files);
        }
    }

    profileImageInput.addEventListener('change', function(event) {
        if (event.target.files.length) {
            handleFiles(event.target.files);
        }
    });

    function handleFiles(files) {
        const file = files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreview.classList.remove('hidden');
                uploadPlaceholder.classList.add('hidden');

                if (currentProfilePicDisplay) {
                    currentProfilePicDisplay.src = e.target.result;
                }

                const topBarAvatar = document.querySelector('.profile-dropdown .profile-icon img');
                if (topBarAvatar) {
                    topBarAvatar.src = e.target.result;
                }
            }
            reader.readAsDataURL(file);
        } else {
            alert("Please select an image file (jpeg, png, gif).");
            imagePreview.classList.add('hidden');
            uploadPlaceholder.classList.remove('hidden');
            imagePreview.src = '#';
            profileImageInput.value = '';
        }
    }
}
