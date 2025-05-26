document.addEventListener("DOMContentLoaded", function () {
  // Modal elements
  const modal = document.getElementById("confirmModal");
  const confirmButton = document.getElementById("confirmButton");
  const cancelButton = document.getElementById("cancelButton");
  const confirmMessage = document.getElementById("confirmMessage");

  let currentAction = null;
  let currentId = null;

  // Show modal function
  function showModal(message, action, id) {
    confirmMessage.textContent = message;
    currentAction = action;
    currentId = id;
    modal.style.display = "flex";
    modal.classList.add("show");
  }

  // Hide modal function
  function hideModal() {
    modal.style.display = "none";
    modal.classList.remove("show");
    currentAction = null;
    currentId = null;
  }

  // Show loading state
  function showLoading(element) {
    element.classList.add("loading");
    element.disabled = true;
  }

  // Hide loading state
  function hideLoading(element) {
    element.classList.remove("loading");
    element.disabled = false;
  }

  // Show message
  function showMessage(message, type = "success") {
    const messageDiv = document.createElement("div");
    messageDiv.className = `message ${type}`;
    messageDiv.textContent = message;

    const content = document.querySelector(".admin-content");
    content.insertBefore(messageDiv, content.firstChild);

    setTimeout(() => {
      messageDiv.remove();
    }, 5000);
  }

  // AJAX request function - FIXED: Use correct endpoint
  function makeRequest(action, data, callback) {
    const xhr = new XMLHttpRequest();
    xhr.open("POST", window.location.href, true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

    // Build form data string
    let formData = "action=" + encodeURIComponent(action);
    for (const key in data) {
      formData +=
        "&" + encodeURIComponent(key) + "=" + encodeURIComponent(data[key]);
    }

    xhr.onreadystatechange = function () {
      if (xhr.readyState === 4) {
        if (xhr.status === 200) {
          try {
            const response = JSON.parse(xhr.responseText);
            callback(response);
          } catch (e) {
            console.error("Error parsing JSON:", e);
            console.log("Response:", xhr.responseText);
            showMessage("Server error: Invalid response format", "error");
          }
        } else {
          console.error("HTTP Error:", xhr.status);
          showMessage("Network error occurred", "error");
        }
      }
    };

    xhr.send(formData);
  }

  // User Management
  document.addEventListener("click", function (e) {
    if (
      e.target.classList.contains("delete-btn") ||
      e.target.closest(".delete-btn")
    ) {
      const button = e.target.classList.contains("delete-btn")
        ? e.target
        : e.target.closest(".delete-btn");
      const userId = button.dataset.userId;
      showModal(
        "Are you sure you want to delete this user? This action cannot be undone.",
        "delete_user",
        userId
      );
    }

    if (
      e.target.classList.contains("promote-btn") ||
      e.target.closest(".promote-btn")
    ) {
      const button = e.target.classList.contains("promote-btn")
        ? e.target
        : e.target.closest(".promote-btn");
      const userId = button.dataset.userId;
      showModal(
        "Are you sure you want to promote this user to admin?",
        "promote_user",
        userId
      );
    }
  });

  // Service Management
  document.addEventListener("click", function (e) {
    if (
      e.target.classList.contains("delete-service-btn") ||
      e.target.closest(".delete-service-btn")
    ) {
      e.preventDefault();
      e.stopPropagation();
      const button = e.target.classList.contains("delete-service-btn")
        ? e.target
        : e.target.closest(".delete-service-btn");
      const serviceId = button.dataset.serviceId;
      showModal(
        "Are you sure you want to delete this service? This action cannot be undone.",
        "delete_service",
        serviceId
      );
    }
  });

  // Review Management
  document.addEventListener("click", function (e) {
    if (
      e.target.classList.contains("delete-review-btn") ||
      e.target.closest(".delete-review-btn")
    ) {
      const button = e.target.classList.contains("delete-review-btn")
        ? e.target
        : e.target.closest(".delete-review-btn");
      const reviewId = button.dataset.reviewId;
      showModal(
        "Are you sure you want to delete this review text? The rating will remain.",
        "delete_review",
        reviewId
      );
    }
  });

  // Category Management - FIXED
  const addCategoryForm = document.getElementById("add-category-form");
  if (addCategoryForm) {
    addCategoryForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const categoryName = document
        .getElementById("category-name")
        .value.trim();

      if (!categoryName) {
        showMessage("Please enter a category name.", "error");
        return;
      }

      const submitBtn = this.querySelector(".add-btn");
      showLoading(submitBtn);

      makeRequest(
        "add_category",
        { categoryName: categoryName },
        function (response) {
          hideLoading(submitBtn);

          if (response.success) {
            showMessage("Category added successfully!");
            document.getElementById("category-name").value = "";

            // Update categories list if provided
            if (response.categories) {
              updateCategoriesList(response.categories);
              updateTagCategorySelect(response.categories);
            } else {
              // Reload page to get updated data
              window.location.reload();
            }
          } else {
            showMessage(response.message || "Failed to add category.", "error");
          }
        }
      );
    });
  }

  // Tag Management - FIXED
  const addTagForm = document.getElementById("add-tag-form");
  if (addTagForm) {
    addTagForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const tagName = document.getElementById("tag-name").value.trim();
      const categoryId = document.getElementById("tag-category").value;

      if (!tagName || !categoryId) {
        showMessage("Please enter a tag name and select a category.", "error");
        return;
      }

      const submitBtn = this.querySelector(".add-btn");
      showLoading(submitBtn);

      makeRequest(
        "add_tag",
        {
          tagName: tagName,
          categoryId: categoryId,
        },
        function (response) {
          hideLoading(submitBtn);

          if (response.success) {
            showMessage("Tag added successfully!");
            document.getElementById("tag-name").value = "";
            document.getElementById("tag-category").value = "";

            // Update tags list if provided
            if (response.tags) {
              updateTagsList(response.tags);
            } else {
              // Reload page to get updated data
              window.location.reload();
            }
          } else {
            showMessage(response.message || "Failed to add tag.", "error");
          }
        }
      );
    });
  }

  // Delete category/tag buttons
  document.addEventListener("click", function (e) {
    if (
      e.target.classList.contains("delete-category-btn") ||
      e.target.closest(".delete-category-btn")
    ) {
      const button = e.target.classList.contains("delete-category-btn")
        ? e.target
        : e.target.closest(".delete-category-btn");
      const categoryId = button.dataset.categoryId;
      showModal(
        "Are you sure you want to delete this category? This will also affect associated tags and services.",
        "delete_category",
        categoryId
      );
    }

    if (
      e.target.classList.contains("delete-tag-btn") ||
      e.target.closest(".delete-tag-btn")
    ) {
      const button = e.target.classList.contains("delete-tag-btn")
        ? e.target
        : e.target.closest(".delete-tag-btn");
      const tagId = button.dataset.tagId;
      showModal(
        "Are you sure you want to delete this tag?",
        "delete_tag",
        tagId
      );
    }
  });

  // Modal confirm button
  confirmButton.addEventListener("click", function () {
    if (!currentAction || !currentId) return;

    showLoading(confirmButton);

    const actionMap = {
      delete_user: { key: "userId", successMsg: "User deleted successfully!" },
      promote_user: {
        key: "userId",
        successMsg: "User promoted to admin successfully!",
      },
      delete_service: {
        key: "serviceId",
        successMsg: "Service deleted successfully!",
      },
      delete_review: {
        key: "reviewId",
        successMsg: "Review deleted successfully!",
      },
      delete_category: {
        key: "categoryId",
        successMsg: "Category deleted successfully!",
      },
      delete_tag: { key: "tagId", successMsg: "Tag deleted successfully!" },
    };

    const actionData = actionMap[currentAction];
    if (!actionData) return;

    const data = {};
    data[actionData.key] = currentId;

    makeRequest(currentAction, data, function (response) {
      hideLoading(confirmButton);
      hideModal();

      if (response.success) {
        showMessage(actionData.successMsg);

        // Remove the element from DOM
        if (currentAction === "delete_user") {
          const userRow = document.querySelector(
            `tr[data-user-id="${currentId}"]`
          );
          if (userRow) userRow.remove();
        } else if (currentAction === "delete_service") {
          const serviceItem = document.querySelector(
            `div[data-service-id="${currentId}"]`
          );
          if (serviceItem) serviceItem.remove();
        } else if (currentAction === "delete_review") {
          const reviewCard = document.querySelector(
            `div[data-review-id="${currentId}"]`
          );
          if (reviewCard) {
            // Only remove the review text, not the whole card
            const reviewContent = reviewCard.querySelector(".review-content");
            const deleteBtn = reviewCard.querySelector(".delete-review-btn");
            if (reviewContent) {
              reviewContent.innerHTML =
                '<p class="no-review">No written review provided.</p>';
            }
            if (deleteBtn) {
              deleteBtn.remove();
            }
          }
        } else if (currentAction === "delete_category") {
          const categoryItem = document.querySelector(
            `div[data-category-id="${currentId}"]`
          );
          if (categoryItem) categoryItem.remove();
        } else if (currentAction === "delete_tag") {
          const tagItem = document.querySelector(
            `div[data-tag-id="${currentId}"]`
          );
          if (tagItem) tagItem.remove();
        } else if (currentAction === "promote_user") {
          const userRow = document.querySelector(
            `tr[data-user-id="${currentId}"]`
          );
          if (userRow) {
            const badgeCell = userRow.querySelector("td:nth-child(7)");
            const actionsCell = userRow.querySelector(".actions-cell");
            if (badgeCell) {
              badgeCell.innerHTML = '<span class="admin-badge">Admin</span>';
            }
            if (actionsCell) {
              const promoteBtn = actionsCell.querySelector(".promote-btn");
              if (promoteBtn) promoteBtn.remove();
            }
          }
        }

        // Update counters
        updateCounters();
      } else {
        showMessage(response.message || "Operation failed.", "error");
      }
    });
  });

  // Modal cancel button
  cancelButton.addEventListener("click", hideModal);

  // Close modal when clicking outside
  modal.addEventListener("click", function (e) {
    if (e.target === modal) {
      hideModal();
    }
  });

  // Update functions
  function updateCategoriesList(categories) {
    const categoriesList = document.getElementById("categories-list");
    if (!categoriesList) return;

    categoriesList.innerHTML = "";
    categories.forEach((category) => {
      const categoryDiv = document.createElement("div");
      categoryDiv.className = "item-row";
      categoryDiv.dataset.categoryId = category.id;
      categoryDiv.innerHTML = `
                <div class="item-info">
                    <span class="item-name">${escapeHtml(category.name)}</span>
                </div>
                <button class="delete-item-btn delete-category-btn" data-category-id="${
                  category.id
                }">
                    <i class="fas fa-trash"></i> Delete
                </button>
            `;
      categoriesList.appendChild(categoryDiv);
    });
  }

  function updateTagsList(tags) {
    const tagsList = document.getElementById("tags-list");
    if (!tagsList) return;

    tagsList.innerHTML = "";
    tags.forEach((tag) => {
      const tagDiv = document.createElement("div");
      tagDiv.className = "item-row";
      tagDiv.dataset.tagId = tag.id;
      tagDiv.innerHTML = `
                <div class="item-info">
                    <span class="item-name">${escapeHtml(tag.name)}</span>
                    <span class="item-category">
                        Category: ${escapeHtml(tag.category_name || "None")}
                    </span>
                </div>
                <button class="delete-item-btn delete-tag-btn" data-tag-id="${
                  tag.id
                }">
                    <i class="fas fa-trash"></i> Delete
                </button>
            `;
      tagsList.appendChild(tagDiv);
    });
  }

  function updateTagCategorySelect(categories) {
    const select = document.getElementById("tag-category");
    if (!select) return;

    // Keep the first option (Select Category)
    const firstOption = select.querySelector('option[value=""]');
    select.innerHTML = "";
    if (firstOption) {
      select.appendChild(firstOption);
    } else {
      const defaultOption = document.createElement("option");
      defaultOption.value = "";
      defaultOption.textContent = "Select Category";
      select.appendChild(defaultOption);
    }

    categories.forEach((category) => {
      const option = document.createElement("option");
      option.value = category.id;
      option.textContent = category.name;
      select.appendChild(option);
    });
  }

  function updateCounters() {
    // Update user counter
    const userRows = document.querySelectorAll("tr[data-user-id]");
    const userCounter = document.querySelector(".admin-header p");
    if (userCounter && userCounter.textContent.includes("Total Users:")) {
      userCounter.textContent = `Total Users: ${userRows.length}`;
    }

    // Update service counter
    const serviceItems = document.querySelectorAll("div[data-service-id]");
    const serviceCounter = document.querySelector(".admin-header p");
    if (
      serviceCounter &&
      serviceCounter.textContent.includes("Total Services:")
    ) {
      serviceCounter.textContent = `Total Services: ${serviceItems.length}`;
    }

    // Update review counter
    const reviewCards = document.querySelectorAll("div[data-review-id]");
    const reviewCounter = document.querySelector(".admin-header p");
    if (reviewCounter && reviewCounter.textContent.includes("Total Reviews:")) {
      reviewCounter.textContent = `Total Reviews: ${reviewCards.length}`;
    }

    // Update category/tag counters
    const categoryItems = document.querySelectorAll("div[data-category-id]");
    const tagItems = document.querySelectorAll("div[data-tag-id]");
    const categoryTagCounter = document.querySelector(".admin-header p");
    if (
      categoryTagCounter &&
      categoryTagCounter.textContent.includes("Categories:")
    ) {
      categoryTagCounter.textContent = `Categories: ${categoryItems.length} | Tags: ${tagItems.length}`;
    }
  }

  function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }

  // Keyboard shortcuts
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && modal.style.display === "flex") {
      hideModal();
    }
  });

  console.log("Admin dashboard initialized successfully!");
});
