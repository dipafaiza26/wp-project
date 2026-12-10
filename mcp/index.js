import { McpServer } from "@modelcontextprotocol/sdk/server/mcp.js";
import { StdioServerTransport } from "@modelcontextprotocol/sdk/server/stdio.js";
import { pool, testConnection } from "./database.js";

const server = new McpServer({
    name: "HearEase MCP Server",
    version: "1.0.0"
});

// Tool 1: Check Server Status
server.tool(
    "check_server_status",
    "Check whether HearEase MCP Server is running",
    {},
    async () => ({
        content: [{
            type: "text",
            text: "HearEase MCP Server is running successfully!"
        }]
    })
);

// Tool 2: Get Appointments
server.tool(
    "get_appointments",
    "Get appointment records from HearEase database",
    {},
    async () => {
        try {
            const [rows] = await pool.execute(
                `SELECT appointment_id, user_id, staff_id,
                        subject, appointment_at, status, notes
                 FROM appointments
                 ORDER BY appointment_at DESC
                 LIMIT 50`
            );

            return {
                content: [{
                    type: "text",
                    text: JSON.stringify(rows, null, 2)
                }]
            };
        } catch (error) {
            return {
                isError: true,
                content: [{
                    type: "text",
                    text: "Appointments Error: " + error.message
                }]
            };
        }
    }
);

// Tool 3: Search Resources
server.tool(
    "search_resources",
    "Get learning resources from HearEase database",
    {},
    async () => {
        try {
            const [rows] = await pool.execute(
                `SELECT resource_id, title, category, description
                 FROM resources
                 ORDER BY resource_id DESC
                 LIMIT 50`
            );

            return {
                content: [{
                    type: "text",
                    text: JSON.stringify(rows, null, 2)
                }]
            };
        } catch (error) {
            return {
                isError: true,
                content: [{
                    type: "text",
                    text: "Resources Error: " + error.message
                }]
            };
        }
    }
);

// Tool 4: Get Messages
server.tool(
    "get_messages",
    "Get recent messages from HearEase database",
    {},
    async () => {
        try {
            const [rows] = await pool.execute(
                `SELECT message_id, sender_id, receiver_id,
                        message_text, is_read, created_at
                 FROM messages
                 ORDER BY created_at DESC
                 LIMIT 50`
            );

            return {
                content: [{
                    type: "text",
                    text: JSON.stringify(rows, null, 2)
                }]
            };
        } catch (error) {
            return {
                isError: true,
                content: [{
                    type: "text",
                    text: "Messages Error: " + error.message
                }]
            };
        }
    }
);

// Tool 5: Get Notifications
server.tool(
    "get_notifications",
    "Get recent notifications from HearEase database",
    {},
    async () => {
        try {
            const [rows] = await pool.execute(
                `SELECT notification_id, user_id, title,
                        body, type, is_read, created_at
                 FROM notifications
                 ORDER BY created_at DESC
                 LIMIT 50`
            );

            return {
                content: [{
                    type: "text",
                    text: JSON.stringify(rows, null, 2)
                }]
            };
        } catch (error) {
            return {
                isError: true,
                content: [{
                    type: "text",
                    text: "Notifications Error: " + error.message
                }]
            };
        }
    }
);

// Tool 6: Get Emergency Alerts
server.tool(
    "get_emergency_alerts",
    "Get emergency alerts from HearEase database",
    {},
    async () => {
        try {
            const [rows] = await pool.execute(
                `SELECT alert_id, user_id, message,
                        status, created_at
                 FROM emergency_alerts
                 ORDER BY created_at DESC
                 LIMIT 50`
            );

            return {
                content: [{
                    type: "text",
                    text: JSON.stringify(rows, null, 2)
                }]
            };
        } catch (error) {
            return {
                isError: true,
                content: [{
                    type: "text",
                    text: "Emergency Alerts Error: " + error.message
                }]
            };
        }
    }
);

// Start MCP Server
async function main() {
    const connected = await testConnection();

    if (!connected) {
        process.exit(1);
    }

    const transport = new StdioServerTransport();

    await server.connect(transport);
}

main().catch((error) => {
    console.error("MCP Server Error:", error.message);
    process.exit(1);
});