local DataStorage = require("datastorage")
local InfoMessage = require("ui/widget/infomessage")
local InputDialog = require("ui/widget/inputdialog")
local LuaSettings = require("luasettings")
local MyClipping = require("clip")
local NetworkMgr = require("ui/network/manager")
local UIManager = require("ui/uimanager")
local WidgetContainer = require("ui/widget/container/widgetcontainer")
local https = require("ssl.https")
local ltn12 = require("ltn12")
local md5 = require("ffi/MD5")
local mime = require("mime")
local rapidjson = require("rapidjson")
local socketutil = require("socketutil")
local _ = require("gettext")

local WordPressImporter = WidgetContainer:extend{
    name = "koreader_wordpress_import",
    settings_file = DataStorage:getSettingsDir() .. "/koreader_wordpress_import.lua",
    credentials_file = DataStorage:getSettingsDir() .. "/koreader_wordpress_import_credentials.json",
}

function WordPressImporter:init()
    self.settings = LuaSettings:open(self.settings_file)
    self.config = self.settings:readSetting("config", {})
    if self.config.username ~= nil or self.config.password ~= nil then
        self.config.username = nil
        self.config.password = nil
        self:saveConfig()
    end
    self.ui.menu:registerToMainMenu(self)
end

function WordPressImporter:addToMainMenu(menu_items)
    menu_items.koreader_wordpress_import = {
        text = _("Send highlights to WordPress"),
        sub_item_table = {
            {
                text = _("Configure WordPress connection"),
                callback = function()
                    self:configure()
                end,
            },
            {
                text = _("Show credentials file location"),
                callback = function()
                    self:showCredentialsFileHelp()
                end,
            },
            {
                text = _("Upload highlights from current book"),
                enabled_func = function()
                    return self.ui and self.ui.document ~= nil
                end,
                callback = function()
                    self:uploadCurrentBook()
                end,
            },
        },
    }
end

function WordPressImporter:configure()
    self:promptSetting("endpoint", _("WordPress REST API endpoint URL"), nil, function()
        self.config.endpoint = (self.config.endpoint or ""):gsub("^%s+", ""):gsub("%s+$", "")
        self:saveConfig()
        self:showMessage(_("Endpoint saved. Credentials file: ") .. self.credentials_file)
    end)
end

function WordPressImporter:promptSetting(key, title, text_type, on_save)
    local dialog
    dialog = InputDialog:new{
        title = title,
        input = self.config[key] or "",
        text_type = text_type,
        buttons = {
            {
                {
                    text = _("Cancel"),
                    id = "close",
                    callback = function()
                        UIManager:close(dialog)
                    end,
                },
                {
                    text = _("Save"),
                    is_enter_default = true,
                    callback = function()
                        self.config[key] = dialog:getInputText()
                        UIManager:close(dialog)
                        on_save()
                    end,
                },
            },
        },
    }
    UIManager:show(dialog)
    dialog:onShowKeyboard()
end

function WordPressImporter:saveConfig()
    self.settings:saveSetting("config", self.config)
    self.settings:flush()
end

function WordPressImporter:showMessage(message)
    UIManager:show(InfoMessage:new{ text = message })
end

function WordPressImporter:showCredentialsFileHelp()
    self:showMessage(
        _("Create this JSON file on the device:\n")
        .. self.credentials_file
        .. _("\n\nIt must contain username and application_password fields.")
    )
end

function WordPressImporter:loadCredentials()
    local file, open_err = io.open(self.credentials_file, "r")
    if not file then
        return nil, _("Could not open credentials file: ")
            .. self.credentials_file .. " (" .. tostring(open_err) .. ")"
    end

    local contents, read_err = file:read("*a")
    file:close()
    if contents == nil then
        return nil, _("Could not read credentials file: ") .. tostring(read_err)
    end

    local decoded_ok, credentials = pcall(rapidjson.decode, contents)
    if not decoded_ok or type(credentials) ~= "table" then
        return nil, _("Credentials file must contain a valid JSON object.")
    end

    local username = credentials.username
    local password = credentials.application_password
    if type(username) ~= "string" or type(password) ~= "string" then
        return nil, _("Credentials JSON needs string fields named username and application_password.")
    end

    username = username:gsub("^%s+", ""):gsub("%s+$", "")
    password = password:gsub("%s", "")
    if username == "" or password == "" then
        return nil, _("Username and application_password in the credentials file cannot be empty.")
    end

    return {
        username = username,
        password = password,
    }
end

function WordPressImporter:postJson(json_body)
    local endpoint = self.config.endpoint or ""

    if not endpoint:match("^https://") then
        return nil, _("Configure the HTTPS WordPress REST API endpoint first.")
    end
    if #json_body > 5 * 1024 * 1024 then
        return nil, _("The JSON export is larger than the WordPress endpoint's 5 MB limit.")
    end

    local credentials, credentials_err = self:loadCredentials()
    if not credentials then
        return nil, credentials_err
    end

    local response_body = {}
    local headers = {
        accept = "application/json",
        authorization = "Basic "
            .. mime.b64(credentials.username .. ":" .. credentials.password):gsub("[\r\n]", ""),
        ["content-type"] = "application/json",
        ["content-length"] = tostring(#json_body),
    }

    socketutil:set_timeout(30, 60)
    local request_ok, success, status = pcall(https.request, {
        url = endpoint,
        method = "POST",
        headers = headers,
        source = ltn12.source.string(json_body),
        sink = ltn12.sink.table(response_body),
    })
    socketutil:reset_timeout()

    if not request_ok then
        return nil, tostring(success)
    end
    if not success then
        return nil, tostring(status)
    end

    local status_code = tonumber(status)
    if not status_code then
        return nil, _("WordPress returned an invalid HTTP status.")
    end

    local response_text = table.concat(response_body)
    local decoded_ok, response = pcall(rapidjson.decode, response_text)
    if status_code < 200 or status_code >= 300 then
        if decoded_ok and type(response) == "table" and response.message then
            return nil, tostring(response.message)
        end
        return nil, "WordPress returned HTTP " .. tostring(status_code) .. "."
    end

    if not decoded_ok or type(response) ~= "table" then
        return nil, _("WordPress returned invalid JSON.")
    end
    return response
end

function WordPressImporter:uploadCurrentBook()
    if not self.ui or not self.ui.document or not self.ui.annotation:hasAnnotations() then
        self:showMessage(_("The current book has no highlights or notes to upload."))
        return
    end

    NetworkMgr:runWhenOnline(function()
        self.ui.annotation:updatePageNumbers(true)
        local parser = MyClipping:new{ ui = self.ui, settings = {} }
        local clippings = parser:parseCurrentDoc()
        local booknotes

        for _, notes in pairs(clippings or {}) do
            booknotes = notes
            break
        end

        if not booknotes or #booknotes == 0 then
            self:showMessage(_("No highlights or notes were found in the current book."))
            return
        end

        local book = {
            title = booknotes.title,
            author = booknotes.author,
            file = booknotes.file,
            number_of_pages = booknotes.number_of_pages,
            md5sum = booknotes.file and md5.sumFile(booknotes.file) or nil,
            created_on = os.time(),
            version = "json/1.0.0",
            entries = {},
        }

        for _, entry in ipairs(booknotes) do
            if type(entry) == "table" and type(entry[1]) == "table" then
                table.insert(book.entries, entry[1])
            end
        end

        if #book.entries == 0 then
            self:showMessage(_("No highlights were found in the current book."))
            return
        end

        local encoded_ok, json_body = pcall(rapidjson.encode, book, { pretty = true })
        if not encoded_ok then
            self:showMessage(_("Could not encode the KOReader JSON export: ") .. tostring(json_body))
            return
        end

        local response, err = self:postJson(json_body)
        if not response then
            self:showMessage(_("WordPress import failed: ") .. tostring(err))
            return
        end

        local imported = response.imported and response.imported[1]
        if not imported then
            self:showMessage(_("WordPress did not confirm the import."))
            return
        end

        self:showMessage(string.format(
            _("Uploaded %d highlights for %s."),
            tonumber(imported.highlight_count) or #book.entries,
            tostring(imported.title or book.title)
        ))
    end)
end

return WordPressImporter
