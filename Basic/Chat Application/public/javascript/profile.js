

const urlParams = new URLSearchParams(window.location.search);

$("#edit-profile-button").parent().find(".viewer").css("maxHeight", 700);

// Edit mode is now handled by redirecting to settings.php

if($("#private-account-state").val() == "1") {
    $("#private-account-state").val("1");
    $("#private-account-button").css("backgroundImage", "url(public/assets/images/icons/on.png)");
} else {
    $("#private-account-state").val("-1");
    $("#private-account-button").css("backgroundImage", "url(public/assets/images/icons/off.png)");
}

$(".picture-back-color").css("color", $("#first-section").css("backgroundColor"));

let p_p_max_height = 150;
let profile_p_height = $(".profile-picture").height();
let profile_p_width = $(".profile-picture").width();


let one_hundred_perc = profile_p_height + profile_p_width;

let height_perc = profile_p_height * 100 / one_hundred_perc;
let width_perc = profile_p_width * 100 / one_hundred_perc;

$(".profile-picture").height(p_p_max_height);
let calc_width = width_perc * p_p_max_height / height_perc;
$(".profile-picture").width(calc_width);

$(".viewer").css({
    width: $("body").width(),
    height: $("body").height()
})

// If we're in edit mode, the close button should redirect to the profile page without the edit parameter
if(urlParams.get('edit') !== null) {
    $(".close-viewer").click(function() {
        // Let the link handle the navigation
        return true;
    });
} else {
    // Normal behavior for other viewers
    $(".close-viewer").click(function() {
        $(".viewer").css("display", "none");
        $("body").css("overflow-y", "scroll");
        return false;
    });
}

$("body").click(function() {
    $("body").css("overflow-y", "scroll");
})

// Add click handler for edit profile button
$("#edit-profile-button").on({
    click: function() {
        // Redirect to settings.php
        window.location.href = $(this).attr("href");
        return false;
    }
});

$(".cover-photo").on({
    click: function() {
        let viewer = $(this).parent().parent().find(".viewer");
        viewer.find(".profile-cover-picture-preview").attr("src", $(".cover-photo").attr("src"));
        viewer.css("display", "block");

        let max_height = 500;

        let height = $(".profile-cover-picture-preview").height();
        let width = $(".profile-cover-picture-preview").width();

        let one_hundred_perc = height + width;

        let height_perc = height * 100 / one_hundred_perc;
        let width_perc = width * 100 / one_hundred_perc;

        if(width_perc > height_perc) {
            $(".profile-cover-picture-preview").height(max_height);
            let calc_width = width_perc * max_height / height_perc;
            $(".profile-cover-picture-preview").width(calc_width);
        } else {
            $(".profile-cover-picture-preview").height(max_height);
            let calc_width = width_perc * max_height / height_perc;
            $(".profile-cover-picture-preview").width(calc_width);
        }


        console.log($(".profile-cover-picture-preview").height());
        console.log($(".profile-cover-picture-preview").width());
        return false;
    }
});

$(".profile-picture").on({
    mouseenter: function() {
        $(".shadow-profile-picture").css("opacity", "0.2");
    },
    mouseleave: function() {
        $(".shadow-profile-picture").css("opacity", "0");
    },
    click: function() {
        let viewer = $(this).parent().parent().find(".viewer");
        viewer.css("display", "block");
        viewer.find(".profile-picture-preview").attr("src", $(".profile-picture").attr("src"));

        let height = $(".profile-picture-preview").height();
        let width = $(".profile-picture-preview").width();

        if(height > width) {
            $(".profile-picture-preview").width($(".profile-picture-preview-container").width());
        } else {
            $(".profile-picture-preview").height($(".profile-picture-preview-container").height());
        }

        return false;
    }
});

let former_changer_dim = $(".former-picture-dim");
let former_changer_height = former_changer_dim.height();
let former_changer_width = former_changer_dim.width();

if(former_changer_height > former_changer_width) {
    former_changer_dim.width("100%");
} else {
    former_changer_dim.height("100%");
}

$("#cover-changer-container").on({
    mouseenter: function() {
        $(this).find(".change-cover-overlay").css("display", "flex");
    },
    mouseleave: function() {
        $(this).find(".change-cover-overlay").css("display", "none");
    }
});

$("#picture-changer-container").on({
    mouseenter: function() {
        $(this).find(".change-image-overlay").css("display", "flex");
    },
    mouseleave: function() {
        $(this).find(".change-image-overlay").css("display", "none");
    }
});

/*
we stopped propagation because we don't need to hide the element when we click on them because, we can only hide them when we
click ooutside of them
*/
$(".profile-picture-preview, .profile-cover-picture-preview, #edit-profile-container, #cover-changer-container").click(function(event) {
    event.stopPropagation();

});

$('#change-avatar').change(function(event) {
    console.log("Avatar file selected");
    if(this.files && this.files[0]) {
        let avatar = $(".former-picture-dim").get(0);
        let reader = new FileReader();

        reader.onload = function(){
            // Update all profile picture instances with the new image
            avatar.src = reader.result;
            $(".profile-picture").attr('src', reader.result);
            console.log("Avatar preview updated");
        }
        reader.readAsDataURL(event.target.files[0]);

        // Show success message
        $(".change-image-text").text("Profile picture selected!");
        setTimeout(function() {
            $(".change-image-text").text("Change Profile Picture");
        }, 2000);

        // Auto-submit the form
        console.log("Auto-submitting form after avatar change");
        setTimeout(function() {
            $("#save-profile-edits-form").submit();
        }, 500);
    }
});

$("#change-cover").change(function(event) {
    console.log("Cover file selected");
    if(this.files && this.files[0]) {
        let cover = $("#cover-changer-dim").get(0);
        let reader = new FileReader();

        reader.onload = function(){
            // Update all cover photo instances with the new image
            cover.src = reader.result;
            $(".cover-photo").attr('src', reader.result);
            console.log("Cover preview updated");
        }
        reader.readAsDataURL(event.target.files[0]);

        // Show success message
        $(".change-cover-text").text("Cover photo selected!");
        setTimeout(function() {
            $(".change-cover-text").text("Change Cover Photo");
        }, 2000);

        // Auto-submit the form
        console.log("Auto-submitting form after cover change");
        setTimeout(function() {
            $("#save-profile-edits-form").submit();
        }, 500);
    }
})

$(".viewer").click(function() {
    $(this).css("display", "none");
})

$(".user-info-section-link").on( {
    mouseenter: function() {
        $(this).find("div p").css("textDecoration", "underline");
    },
    mouseleave: function() {
        $(this).find("div p").css("textDecoration", "none");
    }
}
);

$(".user-media-post").css("height", $(".user-media-post").css("width"))

$("#change-cover-button, #change-picture-button").click(function(event) {
    // Prevent default behavior
    event.preventDefault();

    // Trigger the file input click
    if($(this).attr('id') === 'change-cover-button') {
        $("#change-cover").click();
    } else {
        $("#change-avatar").click();
    }
});

$("#private-account-button").click(function() {
    console.log("TET");
    if($("#private-account-state").val() == "1") {
        $("#private-account-button").css("backgroundImage", "url(public/assets/images/icons/off.png)");
        $("#private-account-state").val("-1");
    } else {
        $(this).css("backgroundImage", "url(public/assets/images/icons/on.png)");
        $("#private-account-state").val("1");
    }
});

//$("#edit-sub-container").height($("#edit-sub-container").parent().height() - $("#edit-profile-header").height());

$(".user-media-post").each(function(index, obj) {
    let img = $(obj).find(".user-media-post-img");

    if(img.width() >= img.height()) {
        img.css("height", "100%");
    } else {
        img.css("width", "100%");
    }
});

// Handle form submission
$("#save-profile-edits-form").submit(function() {
    // Show loading indicator or disable button to prevent double submission
    $(this).find('button[type="submit"]').prop('disabled', true).text('Saving...');

    // Return true to allow form submission
    return true;
});

// Handle profile picture click
$(".profile-picture-cnt").click(function() {
    // Redirect to settings page
    window.location.href = "settings.php";
});

// Handle cover photo click
$("#cover-container").click(function() {
    // Redirect to settings page
    window.location.href = "settings.php";
});

$(".user-media-post").click(function() {;

    let post_id = $(this).find(".pid").val();

    // Check if the post is image(s) only post
    window.location.href = root + "post-viewer.php?pid=" + post_id;
});