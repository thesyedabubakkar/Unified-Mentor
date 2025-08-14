$(document).ready(function() {
    // Simple carousel implementation
    const container = $(".friend-suggestions-container");
    const prevBtn = $("#prev-btn");
    const nextBtn = $("#next-btn");
    const scrollAmount = 400; // Amount to scroll each time

    // Initialize - disable prev button initially
    prevBtn.prop("disabled", true).css("opacity", "0.5");

    // Check if we need next button
    if (container[0].scrollWidth <= container.width()) {
        nextBtn.prop("disabled", true).css("opacity", "0.5");
    }

    // Previous button click
    prevBtn.on("click", function() {
        container.animate({
            scrollLeft: "-=" + scrollAmount
        }, 300, function() {
            updateButtons();
        });
    });

    // Next button click
    nextBtn.on("click", function() {
        container.animate({
            scrollLeft: "+=" + scrollAmount
        }, 300, function() {
            updateButtons();
        });
    });

    // Update button states
    function updateButtons() {
        const scrollLeft = container.scrollLeft();
        const maxScrollLeft = container[0].scrollWidth - container.width();

        // Update prev button
        if (scrollLeft <= 0) {
            prevBtn.prop("disabled", true).css("opacity", "0.5");
        } else {
            prevBtn.prop("disabled", false).css("opacity", "1");
        }

        // Update next button
        if (scrollLeft >= maxScrollLeft) {
            nextBtn.prop("disabled", true).css("opacity", "0.5");
        } else {
            nextBtn.prop("disabled", false).css("opacity", "1");
        }
    }

    // Listen for scroll events
    container.on("scroll", function() {
        updateButtons();
    });

    // Update on window resize
    $(window).on("resize", function() {
        updateButtons();
    });
    // Handle accept friend request
    $(".accept-request-btn").click(function(e) {
        e.preventDefault();
        e.stopPropagation();

        const userId = $(this).data("user-id");
        const requestItem = $(this).closest(".friend-request-item");

        $.ajax({
            url: root + "api/user_relation/accept_request.php",
            type: "POST",
            data: {
                from_user_id: userId
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    $(".green-message-text").text("Friend request accepted!");
                    $(".green-message").css("display", "block");

                    // Remove the request item
                    requestItem.fadeOut(300, function() {
                        $(this).remove();

                        // If no more requests, show the "no requests" message
                        if ($(".friend-request-item").length === 0) {
                            $(".friend-requests-container").html('<p class="no-requests">No pending friend requests</p>');
                        }
                    });
                } else {
                    // Show error message
                    $(".red-message-text").text("Failed to accept friend request. Please try again.");
                    $(".red-message").css("display", "block");
                }
            },
            error: function() {
                // Show error message
                $(".red-message-text").text("An error occurred. Please try again.");
                $(".red-message").css("display", "block");
            }
        });
    });

    // Handle decline friend request
    $(".decline-request-btn").click(function(e) {
        e.preventDefault();
        e.stopPropagation();

        const userId = $(this).data("user-id");
        const requestItem = $(this).closest(".friend-request-item");

        $.ajax({
            url: root + "api/user_relation/decline_request.php",
            type: "POST",
            data: {
                from_user_id: userId
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    $(".green-message-text").text("Friend request declined.");
                    $(".green-message").css("display", "block");

                    // Remove the request item
                    requestItem.fadeOut(300, function() {
                        $(this).remove();

                        // If no more requests, show the "no requests" message
                        if ($(".friend-request-item").length === 0) {
                            $(".friend-requests-container").html('<p class="no-requests">No pending friend requests</p>');
                        }
                    });
                } else {
                    // Show error message
                    $(".red-message-text").text("Failed to decline friend request. Please try again.");
                    $(".red-message").css("display", "block");
                }
            },
            error: function() {
                // Show error message
                $(".red-message-text").text("An error occurred. Please try again.");
                $(".red-message").css("display", "block");
            }
        });
    });

    // Handle add friend
    $(".add-friend-btn").click(function(e) {
        e.preventDefault();
        e.stopPropagation();

        const userId = $(this).data("user-id");
        const suggestionItem = $(this).closest(".friend-suggestion-item");

        $.ajax({
            url: root + "api/user_relation/send_request.php",
            type: "POST",
            data: {
                to_user_id: userId
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    $(".green-message-text").text("Friend request sent!");
                    $(".green-message").css("display", "block");

                    // Update the button
                    suggestionItem.find(".add-friend-btn").text("Request Sent").prop("disabled", true).css({
                        "background-color": "#ccc",
                        "cursor": "default"
                    });
                } else {
                    // Show error message
                    $(".red-message-text").text("Failed to send friend request. Please try again.");
                    $(".red-message").css("display", "block");
                }
            },
            error: function() {
                // Show error message
                $(".red-message-text").text("An error occurred. Please try again.");
                $(".red-message").css("display", "block");
            }
        });
    });

    // Handle notification click
    $(".notification-item").click(function() {
        const link = $(this).find(".notification-link").attr("href");
        if (link) {
            window.location.href = link;
        }
    });
});
