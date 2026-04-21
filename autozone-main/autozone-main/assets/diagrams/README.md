This folder contains the Mermaid source for the system flowchart.

Files:

- `system_flowchart.mmd` — Mermaid source for the expanded system flowchart.
- `system_flowchart.svg` — (generated) SVG output.
- `system_flowchart.png` — (generated) PNG output.

To generate the SVG and PNG locally (requires Node.js and `npx`):

PowerShell (Windows):

```powershell
.\scripts\generate_diagram.ps1
```

Or run the mermaid CLI directly:

```powershell
npx --yes @mermaid-js/mermaid-cli -i assets/diagrams/system_flowchart.mmd -o assets/diagrams/system_flowchart.svg
npx --yes @mermaid-js/mermaid-cli -i assets/diagrams/system_flowchart.mmd -o assets/diagrams/system_flowchart.png
```

If you prefer I commit the generated images for you, tell me and I will run the generation step and add the produced files to the repo.
