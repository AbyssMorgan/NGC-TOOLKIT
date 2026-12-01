#define MyAppName "NGC-TOOLKIT"
#define MyAppVersion "3.0.0"
#define MyAppPHP "8.6"
#define MyAppPublisher "Abyss Morgan"
#define MyAppURL "https://github.com/AbyssMorgan"

[Setup]
ArchitecturesInstallIn64BitMode=x64
AppId={{5B983545-1D38-47CD-9890-0926E0E312CD}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppVerName={#MyAppName}
AppPublisher={#MyAppPublisher}
AppPublisherURL={#MyAppURL}
AppSupportURL={#MyAppURL}
AppUpdatesURL={#MyAppURL}
VersionInfoVersion={#MyAppVersion}.0
VersionInfoDescription={#MyAppName} v{#MyAppVersion}
DefaultDirName={autopf}\{#MyAppName}
DisableDirPage=no
DefaultGroupName={#MyAppName}
OutputDir={#SourcePath}\Build
OutputBaseFilename={#MyAppName}-v{#MyAppVersion}
Compression=lzma
SolidCompression=yes
WizardStyle=modern
Uninstallable=yes
SetupIconFile={#SourcePath}\{#MyAppName}.ico
DisableProgramGroupPage=yes

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Tasks]
Name: "desktopicon"; Description: "{cm:CreateDesktopIcon}"; GroupDescription: "{cm:AdditionalIcons}"; Flags: unchecked

[Files]
Source: "{#SourcePath}\Build\{#MyAppName}-v{#MyAppVersion}-PHP-{#MyAppPHP}.ngcp"; DestDir: "{app}"; Flags: ignoreversion
Source: "{#SourcePath}\LICENSE"; DestDir: "{app}"; Flags: ignoreversion
Source: "{#SourcePath}\{#MyAppName}.ico"; DestDir: "{app}"; Flags: ignoreversion
Source: "{#SourcePath}\Changelog.txt"; DestDir: "{app}"; Flags: ignoreversion

[Icons]
Name: "{userdesktop}\{#MyAppName}"; Filename: "{app}\{#MyAppName}-v{#MyAppVersion}-PHP-{#MyAppPHP}.ngcp"; WorkingDir: "{app}"; IconFilename: "{app}\{#MyAppName}.ico"; Tasks: desktopicon

[Run]
Filename: "{sys}\cmd.exe"; \
    Parameters: "/c """"{autopf}\NGC-UTILITIES\bin\ngcp.cmd"" ""{app}\{#MyAppName}-v{#MyAppVersion}-PHP-{#MyAppPHP}.ngcp"""""; \
    WorkingDir: "{app}"; \
    Description: "{cm:LaunchProgram,{#StringChange(MyAppName, '&', '&&')}}"; \
    Flags: 64bit nowait postinstall skipifsilent
	
[Registry]
Root: HKCR; Subkey: ".ngcs"; ValueType: string; ValueName: ""; ValueData: "NGC.SCRIPT"; Flags: uninsdeletevalue
Root: HKCR; Subkey: "NGC.SCRIPT"; ValueType: string; ValueName: ""; ValueData: "{#MyAppName} Script"; Flags: uninsdeletekey
Root: HKCR; Subkey: "NGC.SCRIPT\DefaultIcon"; ValueType: string; ValueName: ""; ValueData: """{app}\{#MyAppName}.ico"""
Root: HKCR; Subkey: "NGC.SCRIPT\shell"; Flags: uninsdeletekeyifempty
Root: HKCR; Subkey: "NGC.SCRIPT\shell\open"; Flags: uninsdeletekeyifempty
Root: HKCR; Subkey: "NGC.SCRIPT\shell\open\command"; ValueType: string; ValueName: ""; ValueData: """{autopf}\NGC-UTILITIES\bin\ngcp.cmd"" ""{app}\{#MyAppName}-v{#MyAppVersion}-PHP-{#MyAppPHP}.ngcp"" --script ""%1"" %*"
Root: HKCR; Subkey: "NGC.SCRIPT\shell\runas"; Flags: uninsdeletekey
Root: HKCR; Subkey: "NGC.SCRIPT\shell\runas\command"; ValueType: string; ValueName: ""; ValueData: "cmd.exe /c """"{autopf}\NGC-UTILITIES\bin\ngcp.cmd"" ""{app}\{#MyAppName}-v{#MyAppVersion}-PHP-{#MyAppPHP}.ngcp"" --script ""%1"" %*"""""; Flags: uninsdeletevalue

[Code]
procedure DeleteOldFiles;
begin
  DelTree(ExpandConstant('{app}\includes'), True, True, True);
  DelTree(ExpandConstant('{app}\bin'), True, True, True);
end;

procedure CurStepChanged(CurStep: TSetupStep);
begin
  if CurStep = ssInstall then
    DeleteOldFiles;
end;
