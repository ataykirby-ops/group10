Param()

$src = "assets/diagrams/system_flowchart.mmd"
$svg = "assets/diagrams/system_flowchart.svg"
$png = "assets/diagrams/system_flowchart.png"

Write-Host "Generating SVG and PNG from $src"

try {
    npx --yes @mermaid-js/mermaid-cli -i $src -o $svg
    npx --yes @mermaid-js/mermaid-cli -i $src -o $png
    Write-Host "Generated: $svg and $png"
} catch {
    Write-Error "Generation failed. Ensure Node.js and npx are installed. You can also run: npx @mermaid-js/mermaid-cli -i $src -o $svg"
}
