# 🚚 System Migration Guide
This guide will help you move the **Cavite Auto Supplies & Services DSS** system to another computer.

---

## ✅ Step 1: Prepare the New Computer
1.  **Download XAMPP**: Go to [apachefriends.org](https://www.apachefriends.org/index.html) and download XAMPP for Windows.
2.  **Install XAMPP**: Run the installer. Keep all settings as default.
3.  **Start Servers**: Open the **XAMPP Control Panel** and click **Start** for both **Apache** and **MySQL**.

---

## 📦 Step 2: Export Data from Your Computer
*Do this on YOUR computer (the old one)*

1.  Open your browser and go to: `http://localhost/phpmyadmin`
2.  On the left, find and click on the database: **`cavite_auto_dss`**
3.  Click the **Export** tab in the top menu.
4.  Keep the method as **Quick** and format as **SQL**.
5.  Click **Export**.
6.  A file named `cavite_auto_dss.sql` will download. **Save this file to a USB drive** or email it to your colleague.

---

## 📂 Step 3: Transfer the System Files
1.  Go to your project folder: `C:\xampp\htdocs\Cavite_Auto_Supplies_Services_DSS`
2.  **Copy the entire folder** to a USB drive or zip it and send it.
3.  **On the NEW computer**:
    *   Navigate to `C:\xampp\htdocs\`
    *   Paste the folder here.
    *   You should now have: `C:\xampp\htdocs\Cavite_Auto_Supplies_Services_DSS`

---

## 📥 Step 4: Import Data on the New Computer
*Do this on the COLLEAGUE'S computer*

1.  Open `http://localhost/phpmyadmin`
2.  Click **New** in the left sidebar.
3.  Database name: **`cavite_auto_dss`** (Must be exact!).
4.  Click **Create**.
5.  Click the **Import** tab in the top menu.
6.  Click **Choose File** and select the `cavite_auto_dss.sql` file you exported in Step 2.
7.  Click **Import** at the bottom.
8.  You should see a green success message: *"Import has been successfully finished..."*

---

## 🚀 Step 5: Run the System
1.  Open the browser on the new computer.
2.  Go to: `http://localhost/Cavite_Auto_Supplies_Services_DSS`
3.  **Login** with the existing credentials:
    *   **Username:** `admin`
    *   **Password:** `admin123` (or whatever password you currently use)

---

## 🛠️ Troubleshooting
*   **"Access Denied"**: Check `config/db.php`. Ensure user is `root` and password is empty `''`.
*   **"Object not found"**: Ensure the folder name in `C:\xampp\htdocs\` matches the URL exactly.
*   **Blank Screen**: Ensure XAMPP "Apache" module is running green.
