require("dotenv").config();

const express = require("express");
const cors = require("cors");
const mysql = require("mysql2/promise");

const app = express();

// ===============================
// MIDDLEWARE
// ===============================

const allowedOrigins = (
    process.env.CORS_ORIGIN ||
    "http://localhost,http://127.0.0.1"
).split(",").map(origin => origin.trim());

app.use(cors({
    origin: function (origin, callback) {
        if (!origin || allowedOrigins.includes(origin)) {
            return callback(null, true);
        }

        return callback(new Error("Origin not allowed by CORS"));
    }
}));

app.use(express.json({ limit: "20kb" }));

app.use(express.urlencoded({
    extended: true,
    limit: "20kb"
}));

// ===============================
// DATABASE CONNECTION
// ===============================

const db = mysql.createPool({
    host: process.env.DB_HOST,
    port: Number(process.env.DB_PORT || 3306),
    user: process.env.DB_USER,
    password: process.env.DB_PASSWORD,
    database: process.env.DB_NAME,
    waitForConnections: true,
    connectionLimit: 10,
    queueLimit: 0
});

// ===============================
// HOME API
// ===============================

app.get("/", (req, res) => {
    res.send("AppVerse Node.js Backend Running!");
});

// ===============================
// STATUS API
// ===============================

app.get("/api/status", (req, res) => {
    res.json({
        success: true,
        message: "AppVerse API is working"
    });
});

// ===============================
// DATABASE TEST API
// ===============================

app.get("/api/db-test", async (req, res) => {
    try {
        const [tables] = await db.query("SHOW TABLES");

        res.json({
            success: true,
            message: "MySQL connected successfully!",
            database: process.env.DB_NAME,
            tableCount: tables.length
        });

    } catch (error) {
        console.error("Database Error:", error.message);

        res.status(500).json({
            success: false,
            message: "Database connection failed."
        });
    }
});

// ===============================
// GET TEMPLATES API
// ===============================

app.get("/api/templates", async (req, res) => {
    try {
        const [templates] = await db.query(`
            SELECT
                t.id,
                t.title,
                t.description,
                t.image,
                t.price,
                t.category_id,
                c.name AS category_name
            FROM templates t
            LEFT JOIN categories c
                ON t.category_id = c.id
            ORDER BY t.id DESC
        `);

        res.json({
            success: true,
            count: templates.length,
            templates: templates
        });

    } catch (error) {
        console.error("Templates Error:", error.message);

        res.status(500).json({
            success: false,
            message: "Unable to fetch templates."
        });
    }
});

// ===============================
// CONTACT FORM API
// ===============================

app.post("/api/contact", async (req, res) => {
    try {
        const name = String(req.body.name || "").trim();
        const email = String(req.body.email || "").trim();
        const subject = String(req.body.subject || "").trim();
        const message = String(req.body.message || "").trim();

        // Required fields
        if (!name || !email || !subject || !message) {
            return res.status(400).json({
                success: false,
                message: "Please fill all fields."
            });
        }

        // Input length validation
        if (
            name.length > 100 ||
            email.length > 150 ||
            subject.length > 200 ||
            message.length > 5000
        ) {
            return res.status(400).json({
                success: false,
                message: "One or more fields are too long."
            });
        }

        // Email validation
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(email)) {
            return res.status(400).json({
                success: false,
                message: "Please enter a valid email address."
            });
        }

        const sql = `
            INSERT INTO contacts
            (name, email, subject, message)
            VALUES (?, ?, ?, ?)
        `;

        const [result] = await db.execute(sql, [
            name,
            email,
            subject,
            message
        ]);

        res.status(201).json({
            success: true,
            message: "Your message has been submitted successfully!",
            contactId: result.insertId
        });

    } catch (error) {
        console.error("Contact API Error:", error.message);

        res.status(500).json({
            success: false,
            message: "Unable to submit your message. Please try again."
        });
    }
});

// ===============================
// ERROR HANDLER
// ===============================

app.use((error, req, res, next) => {
    console.error("Server Error:", error.message);

    res.status(500).json({
        success: false,
        message: "Something went wrong."
    });
});

// ===============================
// START SERVER
// ===============================

const PORT = process.env.PORT || 3000;

app.listen(PORT, () => {
    console.log(
        `AppVerse backend running on port ${PORT}`
    );
});