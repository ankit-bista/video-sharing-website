// Upload functionality
const uploadBox = document.getElementById("uploadBox")
const fileInput = document.getElementById("fileInput")
const progressContainer = document.getElementById("progressContainer")
const successContainer = document.getElementById("successContainer")
const fileName = document.getElementById("fileName")
const progressFill = document.getElementById("progressFill")
const progressPercent = document.getElementById("progressPercent")
const copyBtn = document.getElementById("copyBtn")
const shareLink = document.getElementById("shareLink")

// Authentication state management
let currentUser = null

// Check if user is logged in on page load
window.addEventListener("DOMContentLoaded", () => {
  console.log("Page loaded, checking authentication...");
  
  const userData = localStorage.getItem("user")
  if (userData) {
    currentUser = JSON.parse(userData)
    updateUIForLoggedInUser()
    console.log("User found in localStorage:", currentUser);
  } else {
    console.log("No user found in localStorage");
  }
  
  // Test backend connection
  fetch("backend/auth-check.php")
    .then(res => res.json())
    .then(data => {
      console.log("Auth check response:", data);
      if (data.loggedIn && !currentUser) {
        // Session exists but no localStorage, sync them
        currentUser = {
          id: data.user_id || null,
          name: data.name,
          plan: data.plan
        };
        localStorage.setItem("user", JSON.stringify(currentUser));
        updateUIForLoggedInUser();
      }
    })
    .catch(err => console.error("Auth check failed:", err));
  
  // Load products even if not logged in
  loadProducts()

  const urlParams = new URLSearchParams(window.location.search)
  const paymentStatus = urlParams.get("payment")
  const plan = urlParams.get("plan")

  if (paymentStatus === "success") {
    const plan = urlParams.get("plan");
    if (plan) {
      alert(`Payment successful! Your ${plan.toUpperCase()} plan is now active.`)
      // Update user's plan in localStorage
      if (currentUser) {
        currentUser.plan = plan
        localStorage.setItem("user", JSON.stringify(currentUser))
        // Refresh auth check to sync session
        fetch("backend/auth-check.php")
          .then(res => res.json())
          .then(data => {
            if (data.loggedIn) {
              currentUser.plan = data.plan || plan;
              localStorage.setItem("user", JSON.stringify(currentUser));
            }
          });
      }
    } else {
      alert("Payment successful! Thank you for your purchase.")
    }
    // Clean URL
    window.history.replaceState({}, document.title, window.location.pathname)
  } else if (paymentStatus === "failed") {
    alert("Payment failed or was cancelled. Please try again.")
    // Clean URL
    window.history.replaceState({}, document.title, window.location.pathname)
  }
})

function updateUIForLoggedInUser() {
  document.getElementById("authButtons").style.display = "none"
  document.getElementById("userMenu").style.display = "flex"
  const userName = currentUser.name || currentUser.full_name || currentUser.email
  document.getElementById("userName").textContent = userName
  // Update dashboard link text to user's name
  const dashboardLink = document.getElementById("dashboardLink")
  if (dashboardLink) {
    dashboardLink.textContent = userName
  }
  
  // Load cart and products
  loadProducts()
  loadCart()
}

function updateUIForLoggedOutUser() {
  document.getElementById("authButtons").style.display = "flex"
  document.getElementById("userMenu").style.display = "none"
}

const loginModal = document.getElementById("loginModal")
const registerModal = document.getElementById("registerModal")
const loginBtn = document.getElementById("loginBtn")
const registerBtn = document.getElementById("registerBtn")
const closeLogin = document.getElementById("closeLogin")
const closeRegister = document.getElementById("closeRegister")
const switchToRegister = document.getElementById("switchToRegister")
const switchToLogin = document.getElementById("switchToLogin")
const logoutBtn = document.getElementById("logoutBtn")

loginBtn.addEventListener("click", () => {
  loginModal.classList.add("active")
})

registerBtn.addEventListener("click", () => {
  registerModal.classList.add("active")
})

closeLogin.addEventListener("click", () => {
  loginModal.classList.remove("active")
})

closeRegister.addEventListener("click", () => {
  registerModal.classList.remove("active")
})

switchToRegister.addEventListener("click", (e) => {
  e.preventDefault()
  loginModal.classList.remove("active")
  registerModal.classList.add("active")
})

switchToLogin.addEventListener("click", (e) => {
  e.preventDefault()
  registerModal.classList.remove("active")
  loginModal.classList.add("active")
})

// Close modal when clicking outside
loginModal.addEventListener("click", (e) => {
  if (e.target === loginModal) {
    loginModal.classList.remove("active")
  }
})

registerModal.addEventListener("click", (e) => {
  if (e.target === registerModal) {
    registerModal.classList.remove("active")
  }
})

document.getElementById("loginForm").addEventListener("submit", async (e) => {
  e.preventDefault()
  console.log("Login form submitted");

  const email = document.getElementById("loginEmail").value
  const password = document.getElementById("loginPassword").value
  
  if (!email || !password) {
    alert("Please enter both email and password");
    return;
  }

  try {
    const response = await fetch("backend/login.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ email, password }),
    })

    if (!response.ok) {
      const errorText = await response.text();
      console.error("Login response error:", response.status, errorText);
      throw new Error(`Server error: ${response.status}`);
    }

    const data = await response.json()
    console.log("Login response:", data);

    if (data.success) {
      currentUser = data.user
      localStorage.setItem("user", JSON.stringify(data.user))
      updateUIForLoggedInUser()
      loginModal.classList.remove("active")
      alert("Login successful!")
    } else {
      alert(data.message || "Login failed")
    }
  } catch (error) {
    console.error("Login error:", error);
    alert("Error connecting to server: " + error.message)
  }
})

document.getElementById("registerForm").addEventListener("submit", async (e) => {
  e.preventDefault()
  console.log("Register form submitted");

  const full_name = document.getElementById("registerName").value
  const email = document.getElementById("registerEmail").value
  const password = document.getElementById("registerPassword").value
  
  if (!full_name || !email || !password) {
    alert("Please fill in all fields");
    return;
  }
  
  if (password.length < 6) {
    alert("Password must be at least 6 characters");
    return;
  }

  try {
    const response = await fetch("backend/register.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ full_name, email, password }),
    })

    if (!response.ok) {
      const errorText = await response.text();
      console.error("Register response error:", response.status, errorText);
      throw new Error(`Server error: ${response.status}`);
    }

    const data = await response.json()
    console.log("Register response:", data);

    if (data.success) {
      currentUser = data.user
      localStorage.setItem("user", JSON.stringify(data.user))
      updateUIForLoggedInUser()
      registerModal.classList.remove("active")
      alert("Registration successful!")
    } else {
      alert(data.message || "Registration failed")
    }
  } catch (error) {
    console.error("Register error:", error);
    alert("Error connecting to server: " + error.message)
  }
})

logoutBtn.addEventListener("click", () => {
  currentUser = null
  localStorage.removeItem("user")
  updateUIForLoggedOutUser()
  alert("Logged out successfully")
})

// Click to browse
uploadBox.addEventListener("click", () => {
  if (!currentUser) {
    alert("Please login to upload videos")
    loginModal.classList.add("active")
    return
  }
  fileInput.click()
})

// File selection
fileInput.addEventListener("change", (e) => {
  const file = e.target.files[0]
  if (file) {
    handleFileUpload(file)
  }
})

// Drag and drop
uploadBox.addEventListener("dragover", (e) => {
  e.preventDefault()
  uploadBox.classList.add("drag-over")
})

uploadBox.addEventListener("dragleave", () => {
  uploadBox.classList.remove("drag-over")
})

uploadBox.addEventListener("drop", (e) => {
  e.preventDefault()
  uploadBox.classList.remove("drag-over")

  if (!currentUser) {
    alert("Please login to upload videos")
    loginModal.classList.add("active")
    return
  }

  const file = e.dataTransfer.files[0]
  if (file && file.type.startsWith("video/")) {
    handleFileUpload(file)
  } else {
    alert("Please upload a video file")
  }
})

function handleFileUpload(file) {
  fileName.textContent = file.name

  // Hide upload box, show progress
  uploadBox.style.display = "none"
  progressContainer.style.display = "block"

  // Create FormData for file upload
  const formData = new FormData()
  formData.append("video", file)

  // Use XMLHttpRequest to track upload progress
  const xhr = new XMLHttpRequest()

  xhr.upload.addEventListener("progress", (e) => {
    if (e.lengthComputable) {
      const progress = (e.loaded / e.total) * 100
      progressFill.style.width = progress + "%"
      progressPercent.textContent = Math.floor(progress) + "%"
    }
  })

  xhr.addEventListener("load", () => {
    if (xhr.status === 200) {
      try {
        const data = JSON.parse(xhr.responseText)

        if (data.success) {
          progressContainer.style.display = "none"
          successContainer.style.display = "block"
          shareLink.value = data.video.url
          console.log("Upload successful:", data);
        } else {
          console.error("Upload failed:", data);
          alert(data.message || "Upload failed. Please try again.")
          resetUploadUI()
        }
      } catch (error) {
        console.error("Error parsing upload response:", error, xhr.responseText);
        alert("Error processing upload response. Please check console for details.")
        resetUploadUI()
      }
    } else {
      console.error("Upload failed with status:", xhr.status, xhr.responseText);
      let errorMsg = "Upload failed";
      try {
        const errorData = JSON.parse(xhr.responseText);
        errorMsg = errorData.message || errorMsg;
      } catch (e) {
        errorMsg = `Upload failed (Status: ${xhr.status})`;
      }
      alert(errorMsg)
      resetUploadUI()
    }
  })

  xhr.addEventListener("error", (e) => {
    console.error("Upload network error:", e);
    alert("Network error. Please check your connection and try again.")
    resetUploadUI()
  })

  xhr.addEventListener("abort", () => {
    console.log("Upload aborted");
    alert("Upload cancelled")
    resetUploadUI()
  })

  xhr.open("POST", "backend/upload.php")
  xhr.send(formData)
}

function resetUploadUI() {
  uploadBox.style.display = "block"
  progressContainer.style.display = "none"
  successContainer.style.display = "none"
  progressFill.style.width = "0%"
  progressPercent.textContent = "0%"
}

// Copy link button
copyBtn.addEventListener("click", () => {
  shareLink.select()
  navigator.clipboard.writeText(shareLink.value).then(() => {
    const originalText = copyBtn.textContent
    copyBtn.textContent = "Copied!"
    setTimeout(() => {
      copyBtn.textContent = originalText
    }, 2000)
  })
})

// FAQ accordion
const faqItems = document.querySelectorAll(".faq-item")

faqItems.forEach((item) => {
  const question = item.querySelector(".faq-question")

  question.addEventListener("click", () => {
    const isActive = item.classList.contains("active")

    // Close all FAQ items
    faqItems.forEach((faqItem) => {
      faqItem.classList.remove("active")
    })

    // Open clicked item if it wasn't active
    if (!isActive) {
      item.classList.add("active")
    }
  })
})

// Smooth scroll for navigation links
document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
  anchor.addEventListener("click", function (e) {
    e.preventDefault()
    const target = document.querySelector(this.getAttribute("href"))
    if (target) {
      target.scrollIntoView({
        behavior: "smooth",
        block: "start",
      })
    }
  })
})

document.querySelectorAll(".btn-plan").forEach((button) => {
  button.addEventListener("click", async (e) => {
    const plan = e.target.getAttribute("data-plan")

    if (!currentUser) {
      alert("Please login to subscribe")
      loginModal.classList.add("active")
      return
    }

    button.disabled = true
    const originalText = button.textContent
    button.textContent = "Processing..."

    try {
      const response = await fetch("backend/subscribe-payment.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({ plan }),
      })

      if (!response.ok) {
        const errorText = await response.text();
        throw new Error(`Server error: ${response.status}`);
      }

      const data = await response.json()

      if (data.success) {
        if (data.is_free) {
          // Free plan activated
          alert("Free plan activated successfully!")
          currentUser.plan = plan
          localStorage.setItem("user", JSON.stringify(currentUser))
          button.disabled = false
          button.textContent = originalText
        } else if (data.payment_url) {
          // Redirect to Khalti payment page for paid plans
          window.location.href = data.payment_url
        } else {
          alert(data.message || "Subscription activated")
          currentUser.plan = plan
          localStorage.setItem("user", JSON.stringify(currentUser))
          button.disabled = false
          button.textContent = originalText
        }
      } else {
        alert(data.message || "Failed to process subscription")
        button.disabled = false
        button.textContent = originalText
      }
    } catch (error) {
      console.error("Subscription error:", error);
      alert("Error connecting to server: " + error.message)
      button.disabled = false
      button.textContent = originalText
    }
  })
})

// Cart functionality
function formatNPR(amount) {
  return "रु " + parseFloat(amount).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

async function loadProducts() {
  try {
    const response = await fetch("backend/get_products.php");
    const data = await response.json();
    
    if (data.success) {
      const productsGrid = document.getElementById("productsGrid");
      if (productsGrid) {
        productsGrid.innerHTML = data.products.map((product, index) => {
          // Create HTML-only product image based on product type
          const productImage = getProductImageHTML(product.name, index);
          return `
          <div class="feature-card">
            <div class="product-image-container">${productImage}</div>
            <h3>${product.name}</h3>
            <p>${product.description}</p>
            <strong>${formatNPR(product.price)}</strong><br><br>
            <button class="btn-primary" onclick="addToCart(${product.id})">Add to Cart</button>
          </div>
        `;
        }).join('');
      }
    }
  } catch (error) {
    console.error("Error loading products:", error);
  }
}

function getProductImageHTML(productName, index) {
  // Create different HTML/CSS images based on product type
  const colors = ['#4A90E2', '#E24A4A', '#4AE2A0'];
  const color = colors[index % colors.length];
  
  if (productName.toLowerCase().includes('shirt') || productName.toLowerCase().includes('t-shirt')) {
    return `
      <div style="width: 100%; height: 200px; background: linear-gradient(135deg, ${color} 0%, ${color}dd 100%); border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;">
        <div style="width: 80px; height: 100px; background: rgba(255,255,255,0.2); border-radius: 8px; position: relative;">
          <div style="position: absolute; top: 20px; left: 50%; transform: translateX(-50%); width: 40px; height: 30px; background: rgba(255,255,255,0.3); border-radius: 4px;"></div>
          <div style="position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); width: 60px; height: 50px; background: rgba(255,255,255,0.2); border-radius: 4px;"></div>
        </div>
        <div style="position: absolute; top: 10px; right: 10px; font-size: 12px; color: rgba(255,255,255,0.8); font-weight: bold;">T-SHIRT</div>
      </div>
    `;
  } else if (productName.toLowerCase().includes('hoodie')) {
    return `
      <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #2C3E50 0%, #34495E 100%); border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;">
        <div style="width: 90px; height: 110px; background: rgba(255,255,255,0.15); border-radius: 8px; position: relative;">
          <div style="position: absolute; top: 15px; left: 50%; transform: translateX(-50%); width: 50px; height: 35px; background: rgba(255,255,255,0.2); border-radius: 6px;"></div>
          <div style="position: absolute; top: 25px; left: -10px; width: 20px; height: 25px; background: rgba(255,255,255,0.15); border-radius: 0 4px 4px 0;"></div>
          <div style="position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); width: 70px; height: 55px; background: rgba(255,255,255,0.1); border-radius: 4px;"></div>
        </div>
        <div style="position: absolute; top: 10px; right: 10px; font-size: 12px; color: rgba(255,255,255,0.8); font-weight: bold;">HOODIE</div>
      </div>
    `;
  } else if (productName.toLowerCase().includes('cap')) {
    return `
      <div style="width: 100%; height: 200px; background: linear-gradient(135deg, #F39C12 0%, #E67E22 100%); border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden;">
        <div style="width: 120px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50% 50% 0 0; position: relative;">
          <div style="position: absolute; top: -20px; left: 50%; transform: translateX(-50%); width: 100px; height: 60px; background: rgba(255,255,255,0.15); border-radius: 50% 50% 0 0;"></div>
          <div style="position: absolute; bottom: -30px; left: 50%; transform: translateX(-50%); width: 80px; height: 40px; background: rgba(255,255,255,0.1); border-radius: 0 0 20px 20px;"></div>
          <div style="position: absolute; top: 20px; left: 50%; transform: translateX(-50%); width: 60px; height: 30px; background: rgba(255,255,255,0.25); border-radius: 4px;"></div>
        </div>
        <div style="position: absolute; top: 10px; right: 10px; font-size: 12px; color: rgba(255,255,255,0.9); font-weight: bold;">CAP</div>
      </div>
    `;
  } else {
    // Generic product placeholder
    return `
      <div style="width: 100%; height: 200px; background: linear-gradient(135deg, ${color} 0%, ${color}dd 100%); border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; position: relative;">
        <div style="font-size: 48px; color: rgba(255,255,255,0.8);">📦</div>
        <div style="position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); font-size: 12px; color: rgba(255,255,255,0.9); font-weight: bold; text-transform: uppercase;">${productName}</div>
      </div>
    `;
  }
}

async function loadCart() {
  if (!currentUser) {
    const cartItems = document.getElementById("cartItems");
    if (cartItems) {
      cartItems.innerHTML = "<p>Please login to view your cart</p>";
    }
    return;
  }

  try {
    const response = await fetch("backend/cart.php");
    const data = await response.json();
    
    if (data.success) {
      updateCartDisplay(data);
    }
  } catch (error) {
    console.error("Error loading cart:", error);
    const cartItems = document.getElementById("cartItems");
    if (cartItems) {
      cartItems.innerHTML = "<p>Error loading cart</p>";
    }
  }
}

function updateCartDisplay(cartData) {
  const cartItems = document.getElementById("cartItems");
  const cartSummary = document.getElementById("cartSummary");
  const cartCount = document.getElementById("cartCount");
  
  if (cartCount) {
    cartCount.textContent = cartData.count || 0;
  }
  
  if (!cartItems) return;
  
  if (cartData.items.length === 0) {
    cartItems.innerHTML = "<p>Your cart is empty</p>";
    if (cartSummary) cartSummary.style.display = "none";
    return;
  }
  
  cartItems.innerHTML = cartData.items.map((item, index) => {
    const productImage = getCartProductImageHTML(item.name, index);
    return `
    <div style="display: flex; align-items: center; padding: 1rem; border-bottom: 1px solid #eee; gap: 1rem;">
      <div style="width: 80px; height: 80px; flex-shrink: 0;">${productImage}</div>
      <div style="flex: 1;">
        <h4>${item.name}</h4>
        <p style="color: #666; font-size: 0.9rem;">${item.description || ''}</p>
        <p>${formatNPR(item.price)} x ${item.quantity} = ${formatNPR(item.total)}</p>
      </div>
      <button onclick="removeFromCart(${item.id})" style="background: #dc3545; color: white; border: none; padding: 0.5rem 1rem; border-radius: 4px; cursor: pointer;">Remove</button>
    </div>
  `;
  }).join('');
  
  const cartTotal = document.getElementById("cartTotal");
  if (cartTotal) {
    cartTotal.textContent = "Total: " + formatNPR(cartData.total);
  }
  if (cartSummary) cartSummary.style.display = "block";
}

function getCartProductImageHTML(productName, index) {
  // Smaller version for cart display
  const colors = ['#4A90E2', '#E24A4A', '#4AE2A0'];
  const color = colors[index % colors.length];
  
  if (productName.toLowerCase().includes('shirt') || productName.toLowerCase().includes('t-shirt')) {
    return `
      <div style="width: 80px; height: 80px; background: linear-gradient(135deg, ${color} 0%, ${color}dd 100%); border-radius: 4px; display: flex; align-items: center; justify-content: center; position: relative;">
        <div style="width: 40px; height: 50px; background: rgba(255,255,255,0.2); border-radius: 4px;">
          <div style="position: absolute; top: 8px; left: 50%; transform: translateX(-50%); width: 20px; height: 15px; background: rgba(255,255,255,0.3); border-radius: 2px;"></div>
        </div>
      </div>
    `;
  } else if (productName.toLowerCase().includes('hoodie')) {
    return `
      <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #2C3E50 0%, #34495E 100%); border-radius: 4px; display: flex; align-items: center; justify-content: center; position: relative;">
        <div style="width: 45px; height: 55px; background: rgba(255,255,255,0.15); border-radius: 4px;">
          <div style="position: absolute; top: 8px; left: 50%; transform: translateX(-50%); width: 25px; height: 18px; background: rgba(255,255,255,0.2); border-radius: 3px;"></div>
        </div>
      </div>
    `;
  } else if (productName.toLowerCase().includes('cap')) {
    return `
      <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #F39C12 0%, #E67E22 100%); border-radius: 4px; display: flex; align-items: center; justify-content: center; position: relative;">
        <div style="width: 60px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 50% 50% 0 0;">
          <div style="position: absolute; top: 10px; left: 50%; transform: translateX(-50%); width: 30px; height: 15px; background: rgba(255,255,255,0.25); border-radius: 2px;"></div>
        </div>
      </div>
    `;
  } else {
    return `
      <div style="width: 80px; height: 80px; background: linear-gradient(135deg, ${color} 0%, ${color}dd 100%); border-radius: 4px; display: flex; align-items: center; justify-content: center;">
        <div style="font-size: 32px;">📦</div>
      </div>
    `;
  }
}

async function addToCart(productId) {
  if (!currentUser) {
    alert("Please login to add items to cart");
    const loginBtn = document.getElementById("loginBtn");
    if (loginBtn) loginBtn.click();
    return;
  }

  try {
    const response = await fetch("backend/cart.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ product_id: productId, quantity: 1 })
    });
    
    const data = await response.json();
    
    if (data.success) {
      alert("Item added to cart!");
      loadCart();
    } else {
      alert(data.message || "Failed to add item to cart");
    }
  } catch (error) {
    console.error("Error adding to cart:", error);
    alert("Error adding item to cart");
  }
}

async function removeFromCart(cartId) {
  try {
    const response = await fetch("backend/cart.php", {
      method: "DELETE",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({ cart_id: cartId })
    });
    
    const data = await response.json();
    
    if (data.success) {
      loadCart();
    } else {
      alert(data.message || "Failed to remove item");
    }
  } catch (error) {
    console.error("Error removing from cart:", error);
    alert("Error removing item");
  }
}

async function checkout() {
  if (!currentUser) {
    alert("Please login to checkout");
    const loginBtn = document.getElementById("loginBtn");
    if (loginBtn) loginBtn.click();
    return;
  }

  try {
    const response = await fetch("backend/cart.php");
    const cartData = await response.json();
    
    if (!cartData.success || cartData.items.length === 0) {
      alert("Your cart is empty");
      return;
    }

    // Create form and submit to payment-request.php
    const form = document.createElement("form");
    form.method = "POST";
    form.action = "payment-request.php";
    
    form.innerHTML = `
      <input type="hidden" name="from_cart" value="1">
      <input type="hidden" name="inputAmount4" value="${cartData.total}">
      <input type="hidden" name="inputPurchasedOrderId4" value="ORDER-${Date.now()}">
      <input type="hidden" name="inputPurchasedOrderName" value="VideoShare Merchandise Order">
    `;
    
    document.body.appendChild(form);
    form.submit();
  } catch (error) {
    console.error("Error during checkout:", error);
    alert("Error processing checkout");
  }
}

// Check for payment success message on page load
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get("payment") === "success") {
  setTimeout(() => {
    alert("Payment successful! Thank you for your purchase.");
    loadCart(); // Refresh cart
    window.history.replaceState({}, document.title, window.location.pathname);
  }, 100);
}

