<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration</title>
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">
    <style>
        #crop-container { max-width: 400px; display: none; margin-bottom: 15px; }
        #crop-image { max-width: 100%; display: block; }
    </style>
</head>
<body>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>

<div class="container mt-5">

    <h2 class="mb-4" id="form-title">User Registration</h2>

    <form id="userform" enctype="multipart/form-data">

        <input type="hidden" name="id" id="user_id" value="">

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control">
                <span class="text-danger" id="first_name_error"></span>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control">
                <span class="text-danger" id="last_name_error"></span>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control">
                <span class="text-danger" id="email_error"></span>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" placeholder="03XXXXXXXXX">
                <span class="text-danger" id="phone_error"></span>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Enter Password">
            <small class="text-muted" id="password_hint" style="display:none;">
                Leave blank to keep the current password.
            </small>
            <span class="text-danger" id="password_error"></span>
        </div>

        <label class="form-label">Hobbies</label>
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="hobbies[]" value="Programming">
                    <label class="form-check-label">Programming</label>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="hobbies[]" value="Design">
                    <label class="form-check-label">Design</label>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="hobbies[]" value="Reading">
                    <label class="form-check-label">Reading</label>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="hobbies[]" value="Gaming">
                    <label class="form-check-label">Gaming</label>
                </div>
            </div>
        </div>
        <span class="text-danger" id="hobbies_error"></span>

        <div class="container mt-5 px-0">
            <h5>Profile Image</h5>

            <!-- Final preview (before editing / after crop confirmed) -->
            <img id="preview-image"
                 src="{{ asset('storage/users/default.png') }}"
                 width="150"
                 height="150"
                 class="border rounded mb-3 d-block">

            <input type="file"
                   id="image-upload"
                   class="form-control mb-3"
                   accept="image/*">

            <!-- Cropper editing area, shown only after picking a file -->
            <div id="crop-container">
                <img id="crop-image">
                <div class="btn-group mt-2" role="group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="rotateLeft">⟲ Rotate Left</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="rotateRight">⟳ Rotate Right</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="confirmCrop">Confirm Crop</button>
                </div>
            </div>

            <span class="text-danger" id="image_error"></span>
        </div>

        <button id="submitBtn" type="submit" class="btn btn-primary">Save User</button>
        <button id="cancelBtn" type="button" class="btn btn-secondary" style="display:none;">Cancel Edit</button>
    </form>

    <hr class="my-5">

    <h3 class="mb-3">All Users</h3>
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Image</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Hobbies</th>
                <th style="width: 150px;">Actions</th>
            </tr>
        </thead>
        <tbody id="usersTableBody"></tbody>
    </table>
</div>

<script>
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

let cropper = null;
let croppedBlob = null; // final processed image blob, sent instead of the raw file if cropping was used

// When a file is chosen, load it into the cropper UI
$('#image-upload').change(function () {
    let file = this.files[0];
    if (!file) return;

    croppedBlob = null; // reset: force a fresh crop for the newly chosen file

    let reader = new FileReader();
    reader.onload = function (e) {
        $('#crop-image').attr('src', e.target.result);
        $('#crop-container').show();

        if (cropper) cropper.destroy();

        cropper = new Cropper(document.getElementById('crop-image'), {
            aspectRatio: 1, // square crop for profile pictures; remove this line for free-form
            viewMode: 1,
            autoCropArea: 1,
        });
    };
    reader.readAsDataURL(file);
});

$('#rotateLeft').click(function () {
    if (cropper) cropper.rotate(-90);
});

$('#rotateRight').click(function () {
    if (cropper) cropper.rotate(90);
});

// Confirm crop: bake the crop + rotation into a single image blob for upload
$('#confirmCrop').click(function () {
    if (!cropper) return;

    let canvas = cropper.getCroppedCanvas({
        width: 400,
        height: 400,
    });

    canvas.toBlob(function (blob) {
        croppedBlob = blob;
        $('#preview-image').attr('src', canvas.toDataURL());
        $('#crop-container').hide();
        cropper.destroy();
        cropper = null;
    }, 'image/jpeg', 0.9);
});

$(document).ready(function () {
    loadUsers();

    // MERGED SUBMIT: sends form fields + the processed image together in one request
    $('#userform').submit(function (e) {
        e.preventDefault();

        let id = $('#user_id').val();
        let formData = new FormData();

        formData.append('first_name', $("input[name='first_name']").val());
        formData.append('last_name', $("input[name='last_name']").val());
        formData.append('email', $("input[name='email']").val());
        formData.append('phone', $("input[name='phone']").val());
        formData.append('password', $("input[name='password']").val());

        $("input[name='hobbies[]']:checked").each(function () {
            formData.append('hobbies[]', $(this).val());
        });

        // Prefer the cropped/rotated blob if the user edited the image;
        // otherwise fall back to the raw selected file (server still auto-resizes it)
        if (croppedBlob) {
            formData.append('image', croppedBlob, 'profile.jpg');
        } else {
            let rawFile = $('#image-upload')[0].files[0];
            if (rawFile) {
                formData.append('image', rawFile);
            }
        }

        let url = '/users';
        if (id) {
            url = '/users/' + id;
            formData.append('_method', 'PUT'); // method spoofing so PUT works with multipart data
        }

        $(".text-danger").html("");

        $.ajax({
            url: url,
            method: 'POST', // always POST; PUT is spoofed above for updates
            data: formData,
            processData: false,
            contentType: false,
            success: function () {
                resetForm();
                loadUsers();
            },
            error: function (xhr) {
                if (xhr.status === 422) {
                    let errors = xhr.responseJSON.errors;
                    $.each(errors, function (field, messages) {
                        $("#" + field + "_error").html(messages.join("<br>"));
                    });
                } else {
                    console.log(xhr.responseText);
                    alert('Something went wrong. Check console.');
                }
            }
        });
    });

    $('#usersTableBody').on('click', '.edit-btn', function () {
        let id = $(this).data('id');

        $.ajax({
            url: '/users/' + id,
            method: 'GET',
            success: function (response) {
                let user = response.data;
                $('#user_id').val(user.id);
                $("input[name='first_name']").val(user.first_name);
                $("input[name='last_name']").val(user.last_name);
                $("input[name='email']").val(user.email);
                $("input[name='phone']").val(user.phone);
                $("input[name='password']").val('');
                $('#image-upload').val('');
                croppedBlob = null;

                $("input[name='hobbies[]']").prop('checked', false);
                (user.hobbies_list || []).forEach(function (hobby) {
                    $("input[name='hobbies[]'][value='" + hobby + "']").prop('checked', true);
                });

                $('#preview-image').attr('src', user.image_url);

                $('#form-title').text('Update User');
                $('#submitBtn').text('Update User');
                $('#cancelBtn').show();
                $('#password_hint').show();

                $('html, body').animate({ scrollTop: 0 }, 300);
            },
            error: function () {
                alert('Could not load that user.');
            }
        });
    });

    $('#usersTableBody').on('click', '.delete-btn', function () {
        let id = $(this).data('id');

        if (!confirm('Are you sure you want to delete this user?')) {
            return;
        }

        $.ajax({
            url: '/users/' + id,
            method: 'DELETE',
            success: function () {
                loadUsers();
            },
            error: function () {
                alert('Could not delete that user.');
            }
        });
    });

    $('#cancelBtn').click(function () {
        resetForm();
    });
});

function loadUsers() {
    $.ajax({
        url: '/users',
        method: 'GET',
        success: function (response) {
            let rows = '';
            response.data.forEach(function (user, index) {
                let hobbies = (user.hobbies_list || []).join(', ');

                rows += `
                    <tr>
                        <td>${index + 1}</td>
                        <td><img src="${user.image_url}" width="60" height="60" class="rounded"></td>
                        <td>${user.first_name} ${user.last_name}</td>
                        <td>${user.email}</td>
                        <td>${user.phone}</td>
                        <td>${hobbies}</td>
                        <td>
                            <button class="btn btn-sm btn-warning edit-btn" data-id="${user.id}">Edit</button>
                            <button class="btn btn-sm btn-danger delete-btn" data-id="${user.id}">Delete</button>
                        </td>
                    </tr>
                `;
            });

            $('#usersTableBody').html(rows);
        }
    });
}

function resetForm() {
    $('#userform')[0].reset();
    $('#user_id').val('');
    $('.text-danger').html('');
    $('#form-title').text('User Registration');
    $('#submitBtn').text('Save User');
    $('#cancelBtn').hide();
    $('#password_hint').hide();
    $('#preview-image').attr('src', '/storage/users/default.png');
    croppedBlob = null;
    $('#crop-container').hide();
    if (cropper) { cropper.destroy(); cropper = null; }
}
</script>

</body>
</html>
