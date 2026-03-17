"""
UML Sequence Diagram — IT Support Work Management System
Presentation-ready version: 3 sections, 2 actors + 5 systems
"""
import sys
sys.stdout.reconfigure(encoding='utf-8')

W, H = 1200, 860
FONT = "Segoe UI, Arial, sans-serif"

X = {
    "admin": 70,
    "emp":   210,
    "web":   390,
    "auth":  555,
    "work":  730,
    "db":    900,
    "notif": 1080,
}

C_BOX   = "#1A3766"
C_BOX_L = "#E8F0FE"
C_LIFE  = "#9AABC8"
C_ACT   = "#93C5FD"
C_ARROW = "#1E293B"
C_DASH  = "#475569"
C_ALT   = "#2563EB"
C_ALT_L = "#EFF6FF"
C_SECT  = "#475569"
C_RET   = "#374151"
PURPLE  = "#7C3AED"
GREEN   = "#059669"
RED     = "#DC2626"

LIFE_TOP = 120
LIFE_BOT = 770
BW, BH   = 128, 50

parts = []
_mc = [0]
def add(s): parts.append(s)
def _uid():
    _mc[0] += 1
    return f"mk{_mc[0]}"

def line(x1,y1,x2,y2,color="#333",w=1.4,dash=""):
    d = f' stroke-dasharray="{dash}"' if dash else ""
    add(f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="{color}" stroke-width="{w}"{d}/>')

def rect(x,y,w,h,fill,stroke="none",sw=1,rx=4):
    add(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" fill="{fill}" stroke="{stroke}" stroke-width="{sw}" rx="{rx}"/>')

def esc(s):
    return s.replace("&","&amp;").replace("<","&lt;").replace(">","&gt;")

def txt(x,y,s,fs=11,bold=False,color="#111",anchor="middle",italic=False):
    fw = "bold" if bold else "normal"
    fi = "italic" if italic else "normal"
    add(f'<text x="{x}" y="{y}" text-anchor="{anchor}" font-family="{FONT}" '
        f'font-size="{fs}" font-weight="{fw}" font-style="{fi}" fill="{color}">{esc(s)}</text>')

def arrow(x1,y,x2,label,color=C_ARROW,lc=None,dash=False,bold_arrow=False):
    if lc is None: lc = color if color not in (C_ARROW,C_DASH) else ("#374151" if dash else C_ARROW)
    uid = _uid()
    add(f'<defs><marker id="{uid}" markerWidth="10" markerHeight="7" refX="9" refY="3.5" orient="auto">'
        f'<polygon points="0 0,10 3.5,0 7" fill="{color}"/></marker></defs>')
    sign = 1 if x2>x1 else -1
    tip  = x2 - sign*10
    d    = ' stroke-dasharray="6,3"' if dash else ""
    sw   = 2.2 if bold_arrow else 1.8
    add(f'<line x1="{x1}" y1="{y}" x2="{tip}" y2="{y}" stroke="{color}" stroke-width="{sw}" marker-end="url(#{uid})"{d}/>')
    mid = (x1+x2)//2
    cw  = int(len(label)*7.4)
    rect(mid-cw//2-4, y-15, cw+8, 18, "white", "none")
    txt(mid, y-3, label, 12, False, lc, italic=dash)

def act_bar(x,y1,y2,color=C_ACT):
    rect(x-6,y1,12,y2-y1,color,C_BOX,0.8)

def sec_label(y, num, title, color="#1A3766"):
    bx,bw = 32, W-64
    rect(bx, y-18, bw, 24, "#F1F5F9", "#CBD5E1", 0.8, 4)
    txt(bx+16, y-1, f"{num}.", 13, True, color, anchor="start")
    txt(bx+38, y-1, title,    13, True, color, anchor="start")

def alt_box(yt,ye,yb):
    bx,bw = 32, W-64
    add(f'<rect x="{bx}" y="{yt}" width="{bw}" height="{yb-yt}" '
        f'fill="{C_ALT_L}" stroke="{C_ALT}" stroke-width="1.4" rx="4"/>')
    line(bx,ye,bx+bw,ye,C_ALT,1.0,"7,3")
    rect(bx,yt,42,20,C_ALT,"none",0,3)
    txt(bx+21,yt+14,"alt",11,True,"white")

def alt_labels(yt,ye,ct,at,ce,ae):
    lx = 80
    for y,c,a in [(yt+15,ct,at),(ye+15,ce,ae)]:
        cw = int(max(len(c)*7.5, len(a)*7.0+10))
        rect(lx-3,y-13,cw+8,30,"white",C_ALT,0.5,3)
        txt(lx,y,    c, 12,True, C_ALT,anchor="start")
        txt(lx+8,y+15,a,11,False,C_ALT,anchor="start")

def actor_top(cx,label):
    add(f'<circle cx="{cx}" cy="58" r="14" fill="white" stroke="{C_BOX}" stroke-width="2.4"/>')
    add(f'<line x1="{cx}" y1="72" x2="{cx}" y2="100" stroke="{C_BOX}" stroke-width="2.4"/>')
    add(f'<line x1="{cx-16}" y1="83" x2="{cx+16}" y2="83" stroke="{C_BOX}" stroke-width="2.4"/>')
    add(f'<line x1="{cx}" y1="100" x2="{cx-12}" y2="118" stroke="{C_BOX}" stroke-width="2.4"/>')
    add(f'<line x1="{cx}" y1="100" x2="{cx+12}" y2="118" stroke="{C_BOX}" stroke-width="2.4"/>')
    txt(cx,132,label,13,True,C_BOX)

# ─── SVG START ────────────────────────────────────────────────
add(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" '
    f'width="{W}" height="{H}" font-family="{FONT}">')
rect(0,0,W,H,"#FAFBFF")   # very light blue-white bg

# Title
rect(0,0,W,38,"#0F1E38")
txt(W//2,25,"UML Sequence Diagram  \u2014  IT Support Work Management System",16,True,"white")

# ── 2 Actors ─────────────────────────────────────────────────
actor_top(X["admin"],   "Admin")
actor_top(X["emp"],     "Employee")

# ── 5 Participant boxes ───────────────────────────────────────
parts_list = [
    ("web",  "Web","Interface"),
    ("auth", "Authentication","System"),
    ("work", "Work Management","System"),
    ("db",   "Database",""),
    ("notif","Notification","System"),
]
for key,l1,l2 in parts_list:
    px = X[key]
    rect(px-BW//2,44,BW,BH,C_BOX_L,C_BOX,1.6)
    if l2:
        txt(px,65,l1,11,True,C_BOX)
        txt(px,80,l2,11,True,C_BOX)
    else:
        txt(px,72,l1,12,True,C_BOX)

# ── Lifelines ─────────────────────────────────────────────────
for key in X:
    lx = X[key]
    add(f'<line x1="{lx}" y1="{LIFE_TOP}" x2="{lx}" y2="{LIFE_BOT}" '
        f'stroke="{C_LIFE}" stroke-width="1.4" stroke-dasharray="7,4"/>')

# ── Bottom boxes ──────────────────────────────────────────────
for key,l1,l2 in parts_list:
    px = X[key]
    rect(px-BW//2,LIFE_BOT,BW,BH,"#E8F0FE",C_BOX,1.4)
    if l2:
        txt(px,LIFE_BOT+20,l1,11,True,C_BOX)
        txt(px,LIFE_BOT+35,l2,11,True,C_BOX)
    else:
        txt(px,LIFE_BOT+28,l1,12,True,C_BOX)

# ══════════════════════════════════════════════════════════════
#  SECTION 1 — Login
# ══════════════════════════════════════════════════════════════
sec_label(148, "1", "Login  (Admin / Employee)")

act_bar(X["web"],  158,256)
act_bar(X["auth"], 170,248)
act_bar(X["db"],   196,240)

arrow(X["emp"]+10, 162, X["web"]-6,  "Enter Username + Password")
arrow(X["web"]+6,  180, X["auth"]-6, "Verify Credentials")
arrow(X["auth"]+6, 200, X["db"]-6,   "Query Account")
arrow(X["db"]-6,   236, X["auth"]+6, "Account Data", dash=True)

# Alt fragment
AT,AE,AB = 264, 322, 386
alt_box(AT,AE,AB)
act_bar(X["auth"],AT+2,AE-2,"#6EE7B7")
act_bar(X["web"], AT+2,AE-2,"#6EE7B7")
act_bar(X["auth"],AE+2,AB-2,"#FCA5A5")
act_bar(X["web"], AE+2,AB-2,"#FCA5A5")
alt_labels(AT,AE,
           "[Login Success]","\u2192  Redirect to Dashboard",
           "[Login Failed]", "\u2192  Show Error Message")
arrow(X["auth"]-6, 284, X["web"]+6,  "Session + Role Assigned", GREEN, dash=True)
arrow(X["web"]-6,  306, X["emp"]+10, "Go to Dashboard",         GREEN, dash=True)
arrow(X["auth"]-6, 346, X["web"]+6,  "Login Failed",            RED,   dash=True)
arrow(X["web"]-6,  368, X["emp"]+10, "Show Error",              RED,   dash=True)

# ══════════════════════════════════════════════════════════════
#  SECTION 2 — Assign Work  (Admin)
# ══════════════════════════════════════════════════════════════
sec_label(404, "2", "Assign Work  \u2014  Admin creates & assigns work to Employee")

act_bar(X["admin"], 414,534)
act_bar(X["web"],   426,528)
act_bar(X["work"],  440,520)
act_bar(X["db"],    456,488)
act_bar(X["notif"], 500,534)

arrow(X["admin"]+10,418, X["web"]-6,  "Create Work Order")
arrow(X["web"]+6,   438, X["work"]-6, "Submit Work Order")
arrow(X["work"]+6,  460, X["db"]-6,   "Save to Database")
arrow(X["db"]-6,    484, X["work"]+6, "Confirm Saved",           dash=True)
arrow(X["work"]+6,  504, X["notif"]-6,"Send Notification")
arrow(X["notif"]-6, 528, X["emp"]+10, "Notify: New Work Assigned",
      PURPLE, PURPLE, dash=True, bold_arrow=True)

# ══════════════════════════════════════════════════════════════
#  SECTION 3 — Start Work  (Employee)
# ══════════════════════════════════════════════════════════════
sec_label(554, "3", "Start Work  \u2014  Employee checks in after receiving notification")

act_bar(X["emp"],   564,680)
act_bar(X["web"],   576,674)
act_bar(X["work"],  590,666)
act_bar(X["db"],    606,642)
act_bar(X["notif"], 652,680)
act_bar(X["admin"], 672,684)

arrow(X["emp"]+10, 568, X["web"]-6,  "Check-in + Upload Photo")
arrow(X["web"]+6,  586, X["work"]-6, "Submit Check-in")
arrow(X["work"]+6, 610, X["db"]-6,   "Update Status + Photo")
arrow(X["db"]-6,   638, X["work"]+6, "Confirm Saved",             dash=True)
arrow(X["work"]+6, 658, X["notif"]-6,"Send Notification")
arrow(X["notif"]-6,676, X["admin"]+10, "Notify Admin: Work Started",
      PURPLE, PURPLE, dash=True, bold_arrow=True)

add('</svg>')

out = "c:/xampp/htdocs/MinorWebsite-main/MinorWebsite-main/assets/sequence_diagram.svg"
with open(out,"w",encoding="utf-8") as f:
    f.write("\n".join(parts))
print(f"Saved: {out}")
