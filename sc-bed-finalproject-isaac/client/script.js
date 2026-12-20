const API_BASE = "/kahuna/api";
const $ = (id) => document.getElementById(id);
let token = "";
let userId = "";
let signupMode = false;
const SESSION_KEY = "kahunaSession";

function showMessage(id, message, type = "success") {
  const box = $(id);
  box.className = "notice " + type;
  box.textContent = message;
  box.hidden = !message;
}

// Store session in localStorage to persist across page reloads.
async function showDashboard(session) {
  token = session.token;
  userId = session.userId;

  $("auth").hidden = true;
  $("dashboard").hidden = false;
  $("logout").hidden = false;
  $("detail").hidden = true;

  $("adminPanel").hidden = session.role !== "admin";

  const firstName = session.name.trim().split(/\s+/)[0];

  $("greeting").textContent = firstName
    ? "Welcome, " + firstName + "."
    : "Manage your products and check your warranties.";

  showMessage("dashboardMessage", "");

  await loadProducts();
}

// Common HTTP request function. Form data matches the starter PHP router's $_POST.
async function api(method, path, data = null, authenticated = false) {
  const headers = { Accept: "application/json" };
  if (authenticated) {
    if (!token) throw new Error("Please sign in first.");
    headers["X-API-KEY"] = token;
    if (userId) headers["X-API-USER"] = userId;
  }
  const options = { method, headers, redirect: "error" };
  if (data !== null) {
    headers["Content-Type"] = "application/x-www-form-urlencoded";
    options.body = new URLSearchParams(data).toString();
  }
  let response;
  try {
    response = await fetch(API_BASE + path, options);
  } catch {
    throw new Error(
      "Could not reach Kahuna Control. Check that the local server is running.",
    );
  }
  let result;
  const raw = await response.text();
  try {
    result = raw ? JSON.parse(raw) : null;
  } catch {
    throw new Error(
      "The server returned an invalid response. Check your PHP API in Postman.",
    );
  }
  if (!response.ok || result?.error) {
    if (response.status === 401 && authenticated)
      showSignedOut("Your session has expired. Please sign in again.");
    const message = result?.error ?? result?.message ?? result?.data?.message;
    throw new Error(
      typeof message === "string"
        ? message
        : "Request failed (HTTP " + response.status + ").",
    );
  }
  return { status: response.status, data: result?.data ?? result };
}

function showAuthMode(createAccount) {
  signupMode = createAccount;
  $("authTitle").textContent = createAccount
    ? "Create your account"
    : "Welcome back";
  $("authSubtitle").textContent = createAccount
    ? "Register your appliances and keep track of their warranties."
    : "Sign in to manage your appliances and warranties.";
  $("loginForm").hidden = createAccount;
  $("signupForm").hidden = !createAccount;
  $("switchPrompt").textContent = createAccount
    ? "Already have an account?"
    : "New to Kahuna?";
  $("switchAuth").textContent = createAccount ? "Sign in" : "Create an account";
  showMessage("authMessage", "");
}
$("switchAuth").addEventListener("click", () => showAuthMode(!signupMode));

// Run a form request and prevent duplicate submissions while waiting.
function handleForm(id, messageId, handler) {
  $(id).addEventListener("submit", async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    showMessage(messageId, "");
    try {
      await handler(Object.fromEntries(new FormData(form)), form);
    } catch (error) {
      showMessage(messageId, error.message, "error");
    } finally {
      button.disabled = false;
    }
  });
}

function updateRoleFields() {
  // Uncomment below to enable admin role selection with security code. For now, all users are treated as regular users.
  // const isAdmin = $("signupRole").value === "admin";
  const isAdmin = false;

  $("adminCodeField").hidden = !isAdmin;
  $("signupAdminCode").required = isAdmin;
  $("signupAdminCode").disabled = !isAdmin;

  if (!isAdmin) {
    $("signupAdminCode").value = "";
  }
}

$("signupRole").addEventListener("change", updateRoleFields);

updateRoleFields();

handleForm("signupForm", "authMessage", async (data, form) => {
  // Register using the selected account type
  const result = await api("POST", "/UserRegistration", data);

  if (result.status !== 201) {
    throw new Error(
      "The API did not confirm account creation. Check the registration endpoint.",
    );
  }

  form.reset();
  updateRoleFields();

  showAuthMode(false);
  $("loginEmail").value = data.email;
  showMessage("authMessage", "Account created. You can now sign in.");
});

handleForm("loginForm", "authMessage", async (data, form) => {
  const result = await api("POST", "/UserAuthentication/login", data);

  const payload = result.data;

  const receivedToken = payload?.token;

  if (typeof receivedToken !== "string" || !receivedToken) {
    throw new Error("Login did not return an authentication token.");
  }

  const session = {
    token: receivedToken,
    userId: String(payload.user.id),
    name: payload.user.name,
    role: payload.user.role,
  };

  // Save session information in the browser tab
  sessionStorage.setItem(SESSION_KEY, JSON.stringify(session));

  form.reset();

  await showDashboard(session);
});

// Attempt to restore session from storage on page load.
async function restoreSession() {
  try {
    const session = JSON.parse(sessionStorage.getItem(SESSION_KEY));

    if (session && session.token) {
      await showDashboard(session);
    }
  } catch (error) {
    showSignedOut();
  }
}

restoreSession();
function createElement(tag, text, className = "") {
  const element = document.createElement(tag);
  element.textContent = text;
  if (className) element.className = className;
  return element;
}
function emptyProducts(title, description) {
  const container = $("products");
  const empty = createElement("div", "", "empty");
  empty.append(createElement("strong", title), createElement("p", description));
  container.replaceChildren(empty);
}
function serialOf(product) {
  return product.serialNumber ?? product.serial_number ?? "";
}
function nameOf(product) {
  return (
    product.productName ??
    product.product_name ??
    product.name ??
    serialOf(product) ??
    "Product"
  );
}
function dateLabel(value) {
  if (!value) return "Not provided";
  const datePart = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
  return datePart
    ? `${datePart[3]}/${datePart[2]}/${datePart[1]}`
    : String(value);
}
function warrantyLabel(product) {
  const days =
    product.warrantyRemainingDays ??
    product.warranty_remaining_days ??
    product.remainingWarrantyDays;
  if (days !== undefined && days !== null && Number.isFinite(Number(days)))
    return Number(days) > 0 ? `${days} days remaining` : "Expired";
  return (
    product.warrantyRemaining ?? product.warranty_remaining ?? "Not provided"
  );
}
async function loadProducts() {
  $("refresh").disabled = true;
  $("productCount").textContent = "Loading…";
  try {
    const result = await api("GET", "/ProductRegistration", null, true);
    if (!token) return;
    const list = Array.isArray(result.data)
      ? result.data
      : (result.data?.products ?? result.data?.registrations);
    if (!Array.isArray(list))
      throw new Error("The API did not return a product list.");
    const valid = list.filter(
      (product) => product && typeof product === "object",
    );
    $("productCount").textContent =
      valid.length + (valid.length === 1 ? " product" : " products");
    if (!valid.length)
      return emptyProducts(
        "No registered products yet",
        "Add your first appliance using the registration form.",
      );
    $("products").replaceChildren();
    valid.forEach((product) => {
      const row = createElement("article", "", "product");
      const icon = createElement("div", "K", "product-icon");
      icon.setAttribute("aria-hidden", "true");
      const main = createElement("div", "", "product-main");
      const serial = serialOf(product);
      main.append(
        createElement("h3", nameOf(product) || "Appliance"),
        createElement("small", serial),
        createElement("small", warrantyLabel(product), "warranty-status"),
      );
      const button = createElement("button", "View details", "secondary");
      button.type = "button";
      button.disabled = !serial;
      button.addEventListener("click", async () => {
        button.disabled = true;
        try {
          await viewProduct(serial);
        } finally {
          button.disabled = false;
        }
      });
      row.append(icon, main, button);
      $("products").append(row);
    });
  } catch (error) {
    if (!token) return;
    $("productCount").textContent = "Unavailable";
    emptyProducts("Could not load products", error.message);
  } finally {
    $("refresh").disabled = false;
  }
}
$("refresh").addEventListener("click", loadProducts);

async function viewProduct(serial) {
  showMessage("dashboardMessage", "");
  try {
    const result = await api(
      "GET",
      "/ProductRegistration/" + encodeURIComponent(serial),
      null,
      true,
    );
    if (!token) return;
    const product = result.data?.product ?? result.data;
    if (!product || typeof product !== "object" || Array.isArray(product))
      throw new Error("The API did not return product details.");
    $("detailTitle").textContent = nameOf(product) || "Product details";
    const years = product.warrantyYears ?? product.warranty_years;
    const fields = [
      ["Serial number", serialOf(product) || serial],
      ["Purchased", dateLabel(product.purchaseDate ?? product.purchase_date)],
      [
        "Warranty duration",
        years == null
          ? "Not provided"
          : years + (Number(years) === 1 ? " year" : " years"),
      ],
      [
        "Warranty expiry",
        dateLabel(product.warrantyExpiry ?? product.warranty_expiry),
      ],
      ["Remaining warranty", warrantyLabel(product)],
    ];
    $("detailFields").replaceChildren();
    fields.forEach(([label, value]) => {
      const field = createElement("div", "");
      field.append(
        createElement("dt", label),
        createElement("dd", String(value)),
      );
      $("detailFields").append(field);
    });
    $("detail").hidden = false;
    $("detail").scrollIntoView({ behavior: "smooth", block: "nearest" });
  } catch (error) {
    if (token) showMessage("dashboardMessage", error.message, "error");
  }
}
$("closeDetail").addEventListener("click", () => {
  $("detail").hidden = true;
});

const now = new Date();
$("purchaseDate").max =
  `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`;

handleForm("registerProduct", "dashboardMessage", async (data, form) => {
  const result = await api("POST", "/ProductRegistration", data, true);
  if (result.status !== 201)
    throw new Error("The API did not confirm product registration.");
  form.reset();
  showMessage("dashboardMessage", "Your product has been registered.");
  await loadProducts();
});

handleForm("addProductForm", "dashboardMessage", async (data, form) => {
  const result = await api("POST", "/ProductRegistration/add", data, true);

  if (result.status !== 201) {
    throw new Error("The API did not confirm product creation.");
  }

  form.reset();

  showMessage("dashboardMessage", "Product added successfully.");
});

function showSignedOut(message = "") {
  token = "";
  userId = "";
  $("dashboard").hidden = true;
  $("logout").hidden = true;
  $("detail").hidden = true;
  $("products").replaceChildren();
  $("detailFields").replaceChildren();
  $("auth").hidden = false;
  $("adminPanel").hidden = true;
  $("addProductForm").reset();
  showAuthMode(false);
  if (message) showMessage("authMessage", message, "info");
}
$("logout").addEventListener("click", async () => {
  $("logout").disabled = true;
  try {
    await api("POST", "/UserAuthentication/logout", null, true);
    showSignedOut("You have signed out.");
  } catch (error) {
    if (token) showMessage("dashboardMessage", error.message, "error");
  } finally {
    $("logout").disabled = false;
  }
});
